<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AuditLog;
use App\Services\BankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use RuntimeException;

class AccountController extends Controller
{
    public function __construct(private readonly BankingService $banking)
    {
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => $request->user()->accounts()->latest()->paginate(15),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'account_type' => ['required', Rule::in(['CHECKING', 'SAVINGS'])],
            'currency' => ['sometimes', 'string', 'size:3'],
        ]);

        $account = $this->banking->createAccount(
            $request->user(),
            $data['account_type'],
            $data['currency'] ?? 'EGP',
            $request->ip(),
        );

        return response()->json(['data' => $account], 201);
    }

    public function show(Request $request, Account $account): JsonResponse
    {
        $this->authorizeAccount($request, $account);

        return response()->json(['data' => $account->load('ledgerEntries')]);
    }

    public function update(Request $request, Account $account): JsonResponse
    {
        $this->authorizeAdmin($request);

        $data = $request->validate([
            'status' => ['required', Rule::in(['ACTIVE', 'FROZEN', 'CLOSED'])],
        ]);

        $old = $account->only(['status']);
        $account->update($data);
        $this->audit($request, 'ACCOUNT_UPDATED', $account, $old, $account->only(['status']));

        return response()->json(['data' => $account]);
    }

    public function freeze(Request $request, Account $account): JsonResponse
    {
        $this->authorizeAdmin($request);

        $old = $account->only(['status']);
        $account->update(['status' => 'FROZEN']);
        $this->audit($request, 'ACCOUNT_FROZEN', $account, $old, $account->only(['status']));

        return response()->json(['data' => $account]);
    }

    public function unfreeze(Request $request, Account $account): JsonResponse
    {
        $this->authorizeAdmin($request);

        $old = $account->only(['status']);
        $account->update(['status' => 'ACTIVE']);
        $this->audit($request, 'ACCOUNT_UNFROZEN', $account, $old, $account->only(['status']));

        return response()->json(['data' => $account]);
    }

    public function deposit(Request $request, Account $account): JsonResponse
    {
        $this->authorizeAccount($request, $account);

        $data = $this->moneyPayload($request);

        try {
            $transaction = $this->banking->deposit($account, (float) $data['amount'], $data['currency'], $request->header('Idempotency-Key'));
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => $transaction->load('ledgerEntries')], 201);
    }

    public function withdraw(Request $request, Account $account): JsonResponse
    {
        $this->authorizeAccount($request, $account);

        $data = $this->moneyPayload($request);

        try {
            $transaction = $this->banking->withdraw($account, (float) $data['amount'], $data['currency'], $request->header('Idempotency-Key'));
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json(['data' => $transaction->load('ledgerEntries')], $transaction->status === 'FAILED' ? 422 : 201);
    }

    private function moneyPayload(Request $request): array
    {
        return $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
        ]);
    }

    private function authorizeAccount(Request $request, Account $account): void
    {
        abort_unless($request->user()->role === 'admin' || $account->user_id === $request->user()->id, 403);
    }

    private function authorizeAdmin(Request $request): void
    {
        abort_unless($request->user()->role === 'admin', 403);
    }

    private function audit(Request $request, string $action, Account $account, ?array $oldValues, ?array $newValues): void
    {
        AuditLog::create([
            'user_id' => $request->user()->id,
            'action' => $action,
            'entity_type' => Account::class,
            'entity_id' => $account->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $request->ip(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\BankTransaction;
use App\Services\BankingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class TransferController extends Controller
{
    public function __construct(private readonly BankingService $banking)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'from_account' => ['required', 'string', 'exists:accounts,account_number'],
            'to_account' => ['required', 'string', 'different:from_account', 'exists:accounts,account_number'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['required', 'string', 'size:3'],
        ]);

        $sender = Account::where('account_number', $data['from_account'])->firstOrFail();
        abort_unless($request->user()->role === 'admin' || $sender->user_id === $request->user()->id, 403);

        $receiver = Account::where('account_number', $data['to_account'])->firstOrFail();

        try {
            $transaction = $this->banking->transfer($sender, $receiver, (float) $data['amount'], $data['currency'], $request->header('Idempotency-Key'));
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'status' => $transaction->status === 'COMPLETED' ? 'success' : 'failed',
            'transaction_id' => $transaction->reference,
            'amount' => $transaction->amount,
            'currency' => $transaction->currency,
            'data' => $transaction->load('ledgerEntries'),
        ], $transaction->status === 'FAILED' ? 422 : 201);
    }

    public function show(Request $request, string $reference): JsonResponse
    {
        $transaction = BankTransaction::where('reference', $reference)
            ->with(['senderAccount', 'receiverAccount', 'ledgerEntries'])
            ->firstOrFail();

        $ownsSender = $transaction->senderAccount?->user_id === $request->user()->id;
        $ownsReceiver = $transaction->receiverAccount?->user_id === $request->user()->id;
        abort_unless($request->user()->role === 'admin' || $ownsSender || $ownsReceiver, 403);

        return response()->json(['data' => $transaction]);
    }
}

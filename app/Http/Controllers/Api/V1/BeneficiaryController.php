<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\Beneficiary;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BeneficiaryController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'data' => Beneficiary::where('user_id', $request->user()->id)
                ->with(['account', 'beneficiaryAccount'])
                ->latest()
                ->paginate(15),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'account_number' => ['required', 'string', 'exists:accounts,account_number'],
            'beneficiary_account_number' => ['required', 'string', 'different:account_number', 'exists:accounts,account_number'],
            'nickname' => ['nullable', 'string', 'max:100'],
        ]);

        $account = Account::where('account_number', $data['account_number'])->firstOrFail();
        abort_unless($account->user_id === $request->user()->id, 403);

        $beneficiaryAccount = Account::where('account_number', $data['beneficiary_account_number'])->firstOrFail();

        $beneficiary = Beneficiary::firstOrCreate([
            'user_id' => $request->user()->id,
            'account_id' => $account->id,
            'beneficiary_account_id' => $beneficiaryAccount->id,
        ], [
            'nickname' => $data['nickname'] ?? null,
        ]);

        return response()->json(['data' => $beneficiary->load(['account', 'beneficiaryAccount'])], 201);
    }

    public function destroy(Request $request, Beneficiary $beneficiary): JsonResponse
    {
        abort_unless($beneficiary->user_id === $request->user()->id, 403);

        $beneficiary->delete();

        return response()->json(status: 204);
    }
}

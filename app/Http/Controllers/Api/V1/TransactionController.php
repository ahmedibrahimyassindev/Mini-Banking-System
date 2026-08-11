<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\BankTransaction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = BankTransaction::query()
            ->with(['senderAccount', 'receiverAccount'])
            ->latest();

        if ($request->user()->role !== 'admin') {
            $accountIds = $request->user()->accounts()->pluck('id');
            $query->where(function ($query) use ($accountIds) {
                $query->whereIn('sender_account_id', $accountIds)
                    ->orWhereIn('receiver_account_id', $accountIds);
            });
        }

        $query->when($request->query('type'), fn ($query, $type) => $query->where('type', strtoupper($type)));
        $query->when($request->query('status'), fn ($query, $status) => $query->where('status', strtoupper($status)));
        $query->when($request->query('account'), function ($query, $accountNumber) {
            $query->whereHas('senderAccount', fn ($query) => $query->where('account_number', $accountNumber))
                ->orWhereHas('receiverAccount', fn ($query) => $query->where('account_number', $accountNumber));
        });
        $query->when($request->query('from'), fn ($query, $from) => $query->whereDate('created_at', '>=', $from));
        $query->when($request->query('to'), fn ($query, $to) => $query->whereDate('created_at', '<=', $to));

        return response()->json(['data' => $query->paginate(20)]);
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

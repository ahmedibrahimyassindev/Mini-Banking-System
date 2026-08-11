<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AuditLog;
use App\Models\BankTransaction;
use App\Models\LedgerEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class BankingService
{
    private const DAILY_WITHDRAWAL_LIMIT = 10000;
    private const DAILY_TRANSFER_LIMIT = 50000;
    private const WITHDRAWAL_FEE = 5;
    private const TRANSFER_FEE = 2.5;

    public function createAccount(User $user, string $type, string $currency, ?string $ipAddress = null): Account
    {
        $account = Account::create([
            'user_id' => $user->id,
            'account_number' => $this->makeAccountNumber(),
            'account_type' => strtoupper($type),
            'currency' => strtoupper($currency),
            'status' => 'ACTIVE',
        ]);

        $this->audit($user, 'ACCOUNT_CREATED', $account, null, $account->toArray(), $ipAddress);

        return $account;
    }

    public function deposit(Account $account, float $amount, string $currency, ?string $idempotencyKey = null): BankTransaction
    {
        if ($existing = $this->findIdempotentTransaction($idempotencyKey)) {
            return $existing;
        }

        return DB::transaction(function () use ($account, $amount, $currency, $idempotencyKey) {
            $locked = Account::whereKey($account->id)->lockForUpdate()->firstOrFail();
            $this->assertAccountCanMoveMoney($locked, strtoupper($currency));

            $transaction = $this->createTransaction('DEPOSIT', $amount, 0, $locked->currency, $idempotencyKey, receiver: $locked);
            $this->credit($transaction, $locked, $amount);
            $transaction->update(['status' => 'COMPLETED', 'completed_at' => now()]);

            return $transaction->load('ledgerEntries');
        });
    }

    public function withdraw(Account $account, float $amount, string $currency, ?string $idempotencyKey = null): BankTransaction
    {
        if ($existing = $this->findIdempotentTransaction($idempotencyKey)) {
            return $existing;
        }

        return DB::transaction(function () use ($account, $amount, $currency, $idempotencyKey) {
            $locked = Account::whereKey($account->id)->lockForUpdate()->firstOrFail();
            $this->assertAccountCanMoveMoney($locked, strtoupper($currency));
            $this->assertDailyLimit($locked, 'WITHDRAWAL', $amount, self::DAILY_WITHDRAWAL_LIMIT);

            $total = $amount + self::WITHDRAWAL_FEE;
            if ((float) $locked->balance < $total) {
                return $this->failedTransaction('WITHDRAWAL', $locked, null, $amount, self::WITHDRAWAL_FEE, $locked->currency, $idempotencyKey, 'Insufficient balance.');
            }

            $transaction = $this->createTransaction('WITHDRAWAL', $amount, self::WITHDRAWAL_FEE, $locked->currency, $idempotencyKey, sender: $locked);
            $this->debit($transaction, $locked, $amount);
            $this->debit($transaction, $locked, self::WITHDRAWAL_FEE);
            $transaction->update(['status' => 'COMPLETED', 'completed_at' => now()]);

            return $transaction->load('ledgerEntries');
        });
    }

    public function transfer(Account $sender, Account $receiver, float $amount, string $currency, ?string $idempotencyKey = null): BankTransaction
    {
        if ($existing = $this->findIdempotentTransaction($idempotencyKey)) {
            return $existing;
        }

        return DB::transaction(function () use ($sender, $receiver, $amount, $currency, $idempotencyKey) {
            $ids = [$sender->id, $receiver->id];
            sort($ids);

            $accounts = Account::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');
            $lockedSender = $accounts[$sender->id];
            $lockedReceiver = $accounts[$receiver->id];

            $this->assertAccountCanMoveMoney($lockedSender, strtoupper($currency));
            $this->assertAccountCanMoveMoney($lockedReceiver, strtoupper($currency));
            $this->assertDailyLimit($lockedSender, 'TRANSFER', $amount, self::DAILY_TRANSFER_LIMIT);

            $total = $amount + self::TRANSFER_FEE;
            if ((float) $lockedSender->balance < $total) {
                return $this->failedTransaction('TRANSFER', $lockedSender, $lockedReceiver, $amount, self::TRANSFER_FEE, $lockedSender->currency, $idempotencyKey, 'Insufficient balance.');
            }

            $transaction = $this->createTransaction('TRANSFER', $amount, self::TRANSFER_FEE, $lockedSender->currency, $idempotencyKey, $lockedSender, $lockedReceiver);
            $this->debit($transaction, $lockedSender, $amount);
            $this->credit($transaction, $lockedReceiver, $amount);
            $this->debit($transaction, $lockedSender, self::TRANSFER_FEE);
            $transaction->update(['status' => 'COMPLETED', 'completed_at' => now()]);

            return $transaction->load('ledgerEntries');
        });
    }

    private function createTransaction(
        string $type,
        float $amount,
        float $fee,
        string $currency,
        ?string $idempotencyKey,
        ?Account $sender = null,
        ?Account $receiver = null,
    ): BankTransaction {
        return BankTransaction::create([
            'reference' => $this->makeTransactionReference(),
            'type' => $type,
            'sender_account_id' => $sender?->id,
            'receiver_account_id' => $receiver?->id,
            'amount' => $amount,
            'fee' => $fee,
            'currency' => $currency,
            'status' => 'PROCESSING',
            'idempotency_key' => $idempotencyKey,
        ]);
    }

    private function failedTransaction(string $type, ?Account $sender, ?Account $receiver, float $amount, float $fee, string $currency, ?string $idempotencyKey, string $reason): BankTransaction
    {
        return BankTransaction::create([
            'reference' => $this->makeTransactionReference(),
            'type' => $type,
            'sender_account_id' => $sender?->id,
            'receiver_account_id' => $receiver?->id,
            'amount' => $amount,
            'fee' => $fee,
            'currency' => $currency,
            'status' => 'FAILED',
            'idempotency_key' => $idempotencyKey,
            'failure_reason' => $reason,
        ]);
    }

    private function debit(BankTransaction $transaction, Account $account, float $amount): void
    {
        $before = (float) $account->balance;
        $after = round($before - $amount, 2);
        $account->update(['balance' => $after]);
        $account->refresh();

        LedgerEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $account->id,
            'entry_type' => 'DEBIT',
            'amount' => $amount,
            'currency' => $account->currency,
            'balance_before' => $before,
            'balance_after' => $after,
        ]);
    }

    private function credit(BankTransaction $transaction, Account $account, float $amount): void
    {
        $before = (float) $account->balance;
        $after = round($before + $amount, 2);
        $account->update(['balance' => $after]);
        $account->refresh();

        LedgerEntry::create([
            'transaction_id' => $transaction->id,
            'account_id' => $account->id,
            'entry_type' => 'CREDIT',
            'amount' => $amount,
            'currency' => $account->currency,
            'balance_before' => $before,
            'balance_after' => $after,
        ]);
    }

    private function assertAccountCanMoveMoney(Account $account, string $currency): void
    {
        if (! $account->isActive()) {
            throw new RuntimeException('Account is not active.');
        }

        if ($account->currency !== $currency) {
            throw new RuntimeException('Currency mismatch.');
        }
    }

    private function assertDailyLimit(Account $account, string $type, float $amount, float $limit): void
    {
        $usedToday = BankTransaction::query()
            ->where('sender_account_id', $account->id)
            ->where('type', $type)
            ->where('status', 'COMPLETED')
            ->whereDate('created_at', today())
            ->sum('amount');

        if (((float) $usedToday + $amount) > $limit) {
            throw new RuntimeException('Daily limit exceeded.');
        }
    }

    private function findIdempotentTransaction(?string $idempotencyKey): ?BankTransaction
    {
        if (! $idempotencyKey) {
            return null;
        }

        return BankTransaction::where('idempotency_key', $idempotencyKey)
            ->with('ledgerEntries')
            ->first();
    }

    private function audit(User $user, string $action, Account $account, ?array $oldValues, ?array $newValues, ?string $ipAddress): void
    {
        AuditLog::create([
            'user_id' => $user->id,
            'action' => $action,
            'entity_type' => Account::class,
            'entity_id' => $account->id,
            'old_values' => $oldValues,
            'new_values' => $newValues,
            'ip_address' => $ipAddress,
        ]);
    }

    private function makeAccountNumber(): string
    {
        do {
            $number = 'ACC-'.random_int(10000000, 99999999);
        } while (Account::where('account_number', $number)->exists());

        return $number;
    }

    private function makeTransactionReference(): string
    {
        return 'TRX-'.now()->format('Ymd').'-'.Str::upper(Str::random(10));
    }
}

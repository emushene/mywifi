<?php

namespace App\Console\Commands;

use App\Models\Payment;
use App\Models\RouterOnboardingToken;
use Illuminate\Console\Command;

class PruneStaleRecords extends Command
{
    protected $signature = 'app:prune-stale';

    protected $description = 'Clean up abandoned pending payments and expired router onboarding tokens';

    public function handle(): int
    {
        $timedOutPayments = Payment::where('status', 'pending')
            ->where('created_at', '<=', now()->subHours(24))
            ->update([
                'status' => 'failed',
                'result_description' => 'Payment timed out.',
            ]);

        $deletedTokens = RouterOnboardingToken::whereNull('used_at')
            ->where('expires_at', '<=', now()->subHours(24))
            ->delete();

        $this->info("Pruned records: {$timedOutPayments} timed-out payments, {$deletedTokens} expired tokens.");

        return self::SUCCESS;
    }
}

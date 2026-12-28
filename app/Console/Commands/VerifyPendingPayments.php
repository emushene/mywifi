<?php

namespace App\Console\Commands;

use App\Jobs\ProvisionWifiAccessJob;
use App\Models\Payment;
use App\Services\Mpesa\DarajaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class VerifyPendingPayments extends Command
{
    protected $signature = 'payments:verify-pending';

    protected $description = 'Query Safaricom Daraja for pending STK Push payments whose callback was missed';

    public function handle(DarajaService $daraja): int
    {
        $pendingPayments = Payment::where('status', 'pending')
            ->whereNotNull('checkout_request_id')
            ->where('created_at', '<=', now()->subMinutes(2))
            ->where('created_at', '>=', now()->subMinutes(30))
            ->get();

        $verified = 0;

        foreach ($pendingPayments as $pending) {
            try {
                $result = $daraja->stkPushQuery((string) $pending->checkout_request_id);
            } catch (Throwable) {
                continue;
            }

            if (! isset($result['ResultCode'])) {
                continue;
            }

            $resultCode = (string) $result['ResultCode'];
            $resultDesc = (string) ($result['ResultDesc'] ?? 'Verified via STK Push query.');
            $dispatched = false;

            DB::transaction(function () use ($pending, $resultCode, $resultDesc, &$dispatched): void {
                $payment = Payment::whereKey($pending->id)
                    ->lockForUpdate()
                    ->first();

                if (! $payment || $payment->status !== 'pending') {
                    return;
                }

                $payment->result_code = $resultCode;
                $payment->result_description = $resultDesc;

                if ($resultCode === '0') {
                    $payment->status = 'paid';
                    $payment->paid_at = now();
                    $payment->save();
                    $dispatched = true;
                } else {
                    $payment->status = 'failed';
                    $payment->save();
                }
            });

            if ($dispatched) {
                ProvisionWifiAccessJob::dispatch($pending->id);
            }

            $verified++;
        }

        $this->info("Pending payments verified: {$verified}");

        return self::SUCCESS;
    }
}

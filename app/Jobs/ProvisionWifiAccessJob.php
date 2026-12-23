<?php

namespace App\Jobs;

use App\Models\Payment;
use App\Services\Mikrotik\WifiAccessService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

class ProvisionWifiAccessJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    /**
     * @var array<int, int>
     */
    public array $backoff = [10, 30, 60, 120];

    public function __construct(
        public int $paymentId
    ) {}

    public function handle(WifiAccessService $wifiAccess): void
    {
        $payment = Payment::find($this->paymentId);

        if (! $payment || $payment->status !== 'paid') {
            return;
        }

        try {
            $session = $wifiAccess->provision($payment);
            $wifiAccess->authorize($session);
        } catch (Throwable $exception) {
            Log::warning('ProvisionWifiAccessJob attempt failed.', [
                'payment_id' => $this->paymentId,
                'attempt' => $this->attempts(),
                'error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}

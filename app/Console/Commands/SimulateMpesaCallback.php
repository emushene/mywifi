<?php

namespace App\Console\Commands;

use App\Http\Controllers\MpesaCallbackController;
use App\Models\Package;
use App\Models\Payment;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SimulateMpesaCallback extends Command
{
    protected $signature = 'mywifi:simulate-mpesa
                            {package_id : Existing package ID}
                            {phone : Kenyan phone number in 254 format}
                            {--result=success : success or failure}';

    protected $description = 'Simulate an M-Pesa callback locally';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('Simulation is only allowed in the local environment.');

            return self::FAILURE;
        }

        $result = $this->option('result');

        if (! in_array($result, ['success', 'failure'], true)) {
            $this->error('Result must be success or failure.');

            return self::FAILURE;
        }

        $phone = preg_replace('/\D+/', '', $this->argument('phone'));

        if (! preg_match('/^254[17]\d{8}$/', $phone)) {
            $this->error('Use a valid Kenyan number, e.g. 254712345678.');

            return self::FAILURE;
        }

        $package = Package::with('location')
            ->where('is_active', true)
            ->find($this->argument('package_id'));

        if (! $package || ! $package->location || ! $package->location->is_active) {
            $this->error('Active package or location not found.');

            return self::FAILURE;
        }

        if ((float) $package->price !== (float) (int) $package->price) {
            $this->error('Package price must be a whole KSh amount.');

            return self::FAILURE;
        }

        $payment = Payment::create([
            'location_id' => $package->location_id,
            'package_id' => $package->id,
            'phone_number' => $phone,
            'amount' => $package->price,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'pending',
            'checkout_request_id' => 'TEST_'.Str::uuid(),
        ]);

        $callback = [
            'MerchantRequestID' => 'TEST_MERCHANT_'.$payment->id,
            'CheckoutRequestID' => $payment->checkout_request_id,
            'ResultCode' => $result === 'success' ? 0 : 1032,
            'ResultDesc' => $result === 'success'
                ? 'The service request is processed successfully.'
                : 'Request cancelled by simulator.',
        ];

        if ($result === 'success') {
            $callback['CallbackMetadata'] = [
                'Item' => [
                    ['Name' => 'Amount', 'Value' => (int) $package->price],
                    ['Name' => 'MpesaReceiptNumber', 'Value' => 'TEST'.$payment->id],
                    ['Name' => 'PhoneNumber', 'Value' => (int) $phone],
                ],
            ];
        }

        $request = Request::create('/', 'POST', [
            'Body' => ['stkCallback' => $callback],
        ]);

        $controller = app(MpesaCallbackController::class);

        // First callback
        $controller->handle($request);

        $payment->refresh();

        // Repeat the same callback to test duplicate handling
        $controller->handle($request);

        $payment->refresh();

        $this->info('Payment simulation completed.');
        $this->line('Payment ID: '.$payment->id);
        $this->line('Expected result: '.$result);
        $this->line('Final status: '.$payment->status);
        $this->line('Receipt: '.($payment->mpesa_receipt_number ?? 'None'));
        $this->line('Paid at: '.($payment->paid_at ?? 'Not paid'));

        return self::SUCCESS;
    }
}

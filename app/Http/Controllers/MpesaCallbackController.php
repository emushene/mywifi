<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Services\Mikrotik\WifiAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class MpesaCallbackController extends Controller
{
    public function handle(
        Request $request,
        WifiAccessService $wifiAccess
    ): JsonResponse {
        $callback = $request->input('Body.stkCallback');

        if (! is_array($callback)) {
            Log::warning('Invalid M-Pesa callback received.');

            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        $checkoutId = $callback['CheckoutRequestID'] ?? null;
        $resultCode = (string) ($callback['ResultCode'] ?? '');
        $description = $callback['ResultDesc'] ?? 'No description supplied';

        if (! $checkoutId) {
            Log::warning('M-Pesa callback has no CheckoutRequestID.');

            return response()->json(['ResultCode' => 0, 'ResultDesc' => 'Accepted']);
        }

        $metadata = [];

        foreach ($callback['CallbackMetadata']['Item'] ?? [] as $item) {
            if (isset($item['Name'])) {
                $metadata[$item['Name']] = $item['Value'] ?? null;
            }
        }

        $paidPayment = null;

        DB::transaction(function () use (
            $checkoutId,
            $resultCode,
            $description,
            $metadata,
            &$paidPayment
        ) {
            $payment = Payment::where('checkout_request_id', $checkoutId)
                ->lockForUpdate()
                ->first();

            if (! $payment) {
                Log::warning('M-Pesa callback does not match a payment.', [
                    'checkout_request_id' => $checkoutId,
                ]);

                return;
            }

            // Never process a payment twice.
            if ($payment->status === 'paid') {
                return;
            }

            $payment->result_code = $resultCode;
            $payment->result_description = $description;

            if ($resultCode !== '0') {
                $payment->status = 'failed';
                $payment->save();

                return;
            }

            $callbackAmount = $metadata['Amount'] ?? null;
            $callbackPhone = $metadata['PhoneNumber'] ?? null;
            $receipt = $metadata['MpesaReceiptNumber'] ?? null;

            $normalizedPhone = $callbackPhone
                ? preg_replace('/\D+/', '', (string) $callbackPhone)
                : null;

            // Check the callback against the original payment.
            if (
                ! $receipt ||
                ! $callbackAmount ||
                (float) $callbackAmount !== (float) $payment->amount ||
                $normalizedPhone !== $payment->phone_number
            ) {
                Log::warning('M-Pesa callback details did not match payment.', [
                    'payment_id' => $payment->id,
                    'checkout_request_id' => $checkoutId,
                ]);

                $payment->result_description =
                    'Callback received, but payment details could not be verified.';
                $payment->save();

                return;
            }

            $payment->status = 'paid';
            $payment->mpesa_receipt_number = $receipt;
            $payment->paid_at = now();
            $payment->save();

            $paidPayment = $payment;
        });

        if ($paidPayment) {
            try {
                $session = $wifiAccess->provision($paidPayment);
                $wifiAccess->authorize($session);
            } catch (Throwable $exception) {
                Log::error('Wi-Fi session provisioning failed after M-Pesa payment.', [
                    'payment_id' => $paidPayment->id,
                    'error' => $exception->getMessage(),
                ]);
            }
        }

        return response()->json([
            'ResultCode' => 0,
            'ResultDesc' => 'Accepted',
        ]);
    }
}

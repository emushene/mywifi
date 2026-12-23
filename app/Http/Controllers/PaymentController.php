<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Payment;
use App\Services\Mpesa\DarajaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

class PaymentController extends Controller
{
    public function stkPush(
        Request $request,
        DarajaService $daraja
    ): JsonResponse {
        $validated = $request->validate([
            'package_id' => ['required', 'integer', 'exists:packages,id'],
            'phone_number' => ['required', 'string', 'max:20'],
            'device_mac' => [
                'nullable',
                'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/',
            ],
        ]);

        $package = Package::with('location')
            ->where('is_active', true)
            ->findOrFail($validated['package_id']);

        if (! $package->location || ! $package->location->is_active) {
            return response()->json([
                'message' => 'This package is currently unavailable.',
            ], 422);
        }

        if ((float) $package->price !== (float) (int) $package->price) {
            return response()->json([
                'message' => 'This package price must be a whole KSh amount.',
            ], 422);
        }

        $phone = preg_replace('/\D+/', '', $validated['phone_number']);

        if (str_starts_with($phone, '0')) {
            $phone = '254'.substr($phone, 1);
        } elseif (
            str_starts_with($phone, '7') ||
            str_starts_with($phone, '1')
        ) {
            $phone = '254'.$phone;
        }

        if (! preg_match('/^254[17]\d{8}$/', $phone)) {
            return response()->json([
                'message' => 'Enter a valid Kenyan mobile number.',
            ], 422);
        }

        $payment = Payment::create([
            'public_id' => (string) Str::uuid(),
            'location_id' => $package->location_id,
            'package_id' => $package->id,
            'phone_number' => $phone,
            'device_mac' => $validated['device_mac'] ?? null,
            'amount' => $package->price,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'pending',
        ]);

        try {
            $result = $daraja->stkPush(
                $phone,
                (float) $package->price,
                'MW'.$payment->id,
                'WiFi Package'
            );

            $payment->update([
                'merchant_request_id' => $result['MerchantRequestID'] ?? null,
                'checkout_request_id' => $result['CheckoutRequestID'],
                'result_description' => $result['ResponseDescription'] ?? null,
            ]);

            return response()->json([
                'message' => 'STK Push sent. Check your phone and enter your M-Pesa PIN.',
                'payment_reference' => $payment->public_id,
                'status' => 'pending',
            ]);

        } catch (Throwable $exception) {
            Log::error('MyWiFi STK Push initiation failed.', [
                'payment_id' => $payment->id,
                'error' => $exception->getMessage(),
            ]);

            $payment->update([
                'status' => 'failed',
                'result_description' => 'STK Push initiation failed.',
            ]);

            return response()->json([
                'message' => 'We could not initiate payment. Please try again.',
                'payment_reference' => $payment->public_id,
                'status' => 'failed',
            ], 502);
        }
    }

    public function status(string $publicId): JsonResponse
    {
        $payment = Payment::with('wifiSession')
            ->where('public_id', $publicId)
            ->firstOrFail();

        $messages = [
            'pending' => 'Waiting for M-Pesa confirmation.',
            'paid' => 'Payment successful. Connecting your device...',
            'failed' => 'Payment was unsuccessful. Please try again.',
        ];

        $payload = [
            'status' => $payment->status,
            'message' => $messages[$payment->status] ?? 'Payment status unavailable.',
            'paid_at' => $payment->paid_at?->toISOString(),
        ];

        if ($payment->status === 'paid' && $payment->wifiSession) {
            $payload['wifi_session'] = [
                'status' => $payment->wifiSession->status,
                'username' => $payment->wifiSession->hotspot_username,
                'password' => $payment->wifiSession->hotspot_password,
            ];
        }

        return response()->json($payload);
    }
}

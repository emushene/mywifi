<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Payment;
use App\Models\WifiSession;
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
            'router_id' => ['nullable', 'integer', 'exists:routers,id'],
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

        $deviceMac = isset($validated['device_mac'])
            ? strtoupper(trim($validated['device_mac']))
            : null;

        if ($deviceMac !== null) {
            $hasActiveSession = WifiSession::where('device_mac', $deviceMac)
                ->where('status', 'active')
                ->whereNotNull('expires_at')
                ->where('expires_at', '>', now())
                ->exists();

            if ($hasActiveSession) {
                return response()->json([
                    'message' => 'This device already has an active Wi-Fi session. Use Reconnect at the top.',
                ], 422);
            }
        }

        $recentPending = Payment::where('phone_number', $phone)
            ->where('package_id', $package->id)
            ->where('status', 'pending')
            ->where('created_at', '>=', now()->subSeconds(60))
            ->exists();

        if ($recentPending) {
            return response()->json([
                'message' => 'A payment request was just sent to your phone. Please check your M-Pesa prompt.',
            ], 429);
        }

        $payment = Payment::create([
            'public_id' => (string) Str::uuid(),
            'location_id' => $package->location_id,
            'router_id' => $validated['router_id'] ?? null,
            'package_id' => $package->id,
            'phone_number' => $phone,
            'device_mac' => $deviceMac,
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

    public function status(Request $request, string $publicId): JsonResponse
    {
        $payment = Payment::with('wifiSession')
            ->where('public_id', $publicId)
            ->firstOrFail();

        $rawMac = $request->query('device_mac');
        $requestMac = is_string($rawMac) && preg_match('/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/', trim($rawMac)) === 1
            ? strtoupper(trim($rawMac))
            : null;

        $messages = [
            'pending' => 'Waiting for M-Pesa confirmation.',
            'paid' => 'Payment successful. Connecting your device...',
            'failed' => 'Payment was unsuccessful. Please try again.',
        ];

        $payload = [
            'status' => $payment->status,
            'message' => $messages[$payment->status] ?? 'Payment status unavailable.',
            'paid_at' => $payment->paid_at?->toISOString(),
            'ready_to_connect' => false,
            'provisioning_failed' => false,
        ];

        if ($payment->status === 'paid') {
            $session = $payment->wifiSession;

            if (! $session) {
                $payload['message'] = 'Payment confirmed! Creating your Wi-Fi access...';
            } elseif ($session->status === 'provisioning') {
                $payload['message'] = 'Payment confirmed! Activating your account on the router...';
            } elseif ($session->status === 'failed') {
                $payload['message'] = 'Payment confirmed, but router activation failed. Tap Reconnect shortly or contact support.';
                $payload['provisioning_failed'] = true;
            } elseif (in_array($session->status, ['provisioned', 'active'], true)) {
                $boundMac = $session->device_mac !== null ? strtoupper(trim($session->device_mac)) : null;

                if ($boundMac !== null && $requestMac !== $boundMac) {
                    $payload['message'] = 'Payment confirmed. This session is already bound to a device.';
                } else {
                    $payload['message'] = 'Payment confirmed! Connecting you to the internet now...';
                    $payload['ready_to_connect'] = true;
                    $payload['wifi_session'] = [
                        'status' => $session->status,
                        'username' => $session->hotspot_username,
                        'password' => $session->hotspot_password,
                    ];
                }
            }
        }

        return response()->json($payload);
    }

    public function reconnect(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'identifier' => ['required', 'string', 'min:4', 'max:50'],
            'device_mac' => [
                'nullable',
                'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/',
            ],
        ]);

        $raw = trim($validated['identifier']);
        $receipt = strtoupper($raw);
        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        $normalizedPhone = null;

        if ($digits !== '') {
            if (str_starts_with($digits, '0')) {
                $normalizedPhone = '254'.substr($digits, 1);
            } elseif (str_starts_with($digits, '7') || str_starts_with($digits, '1')) {
                $normalizedPhone = '254'.$digits;
            } else {
                $normalizedPhone = $digits;
            }
        }

        $isPhoneLookup = $normalizedPhone !== null && preg_match('/^254[17]\d{8}$/', $normalizedPhone) === 1;
        $deviceMac = isset($validated['device_mac']) ? strtoupper(trim($validated['device_mac'])) : null;

        $genericError = [
            'message' => 'No active Wi-Fi session found for that phone number or M-Pesa receipt.',
        ];

        $session = WifiSession::with('payment')
            ->where(function ($query): void {
                $query->where(function ($active): void {
                    $active->where('status', 'active')
                        ->whereNotNull('expires_at')
                        ->where('expires_at', '>', now());
                })->orWhere(function ($provisioned): void {
                    $provisioned->where('status', 'provisioned')
                        ->where(function ($exp): void {
                            $exp->whereNull('expires_at')
                                ->orWhere('expires_at', '>', now());
                        });
                });
            })
            ->where(function ($query) use ($isPhoneLookup, $normalizedPhone, $receipt): void {
                if ($isPhoneLookup) {
                    $query->where('phone_number', $normalizedPhone);
                } else {
                    $query->whereHas('payment', fn ($p) => $p->where('mpesa_receipt_number', $receipt));
                }
            })
            ->latest()
            ->first();

        if (! $session) {
            return response()->json($genericError, 404);
        }

        $boundMac = $session->device_mac !== null ? strtoupper(trim($session->device_mac)) : null;

        // Active sessions are strictly pegged to their bound device MAC.
        if ($session->status === 'active' && ($boundMac === null || $deviceMac === null || $boundMac !== $deviceMac)) {
            return response()->json($genericError, 404);
        }

        // Provisioned sessions with a bound MAC also require an exact MAC match.
        if ($boundMac !== null && ($deviceMac === null || $boundMac !== $deviceMac)) {
            return response()->json($genericError, 404);
        }

        // If a provisioned session has no MAC yet and the caller provides one, bind it now.
        if ($boundMac === null && $deviceMac !== null) {
            $session->update(['device_mac' => $deviceMac]);
        }

        return response()->json([
            'status' => 'found',
            'message' => 'Active session found. Reconnecting your device...',
            'wifi_session' => [
                'status' => $session->status,
                'username' => $session->hotspot_username,
                'password' => $session->hotspot_password,
                'expires_at' => $session->expires_at?->toISOString(),
            ],
        ]);
    }
}

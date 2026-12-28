<?php

namespace App\Services\Mpesa;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DarajaService
{
    private function baseUrl(): string
    {
        return config('services.mpesa.environment') === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';
    }

    /**
     * Obtain an OAuth access token from Safaricom (cached for 50 minutes).
     */
    public function getAccessToken(): string
    {
        $key = config('services.mpesa.consumer_key');
        $secret = config('services.mpesa.consumer_secret');

        if (! $key || ! $secret) {
            throw new RuntimeException(
                'M-Pesa consumer credentials are not configured.'
            );
        }

        $cacheKey = 'daraja_oauth_token_'.md5($this->baseUrl().'|'.$key);

        return Cache::remember($cacheKey, now()->addMinutes(50), function () use ($key, $secret): string {
            $response = Http::withBasicAuth($key, $secret)
                ->acceptJson()
                ->timeout(20)
                ->get($this->baseUrl().'/oauth/v1/generate', [
                    'grant_type' => 'client_credentials',
                ]);

            if (! $response->successful()) {
                Log::error('Daraja OAuth request failed.', [
                    'status' => $response->status(),
                    'response' => $response->json(),
                ]);

                throw new RuntimeException(
                    'Unable to authenticate with Safaricom Daraja.'
                );
            }

            $token = $response->json('access_token');

            if (! $token) {
                throw new RuntimeException(
                    'Safaricom did not return an access token.'
                );
            }

            return $token;
        });
    }

    /**
     * Initiate an M-Pesa STK Push request.
     */
    public function stkPush(
        string $phoneNumber,
        float $amount,
        string $accountReference,
        string $description
    ): array {
        $shortcode = config('services.mpesa.shortcode');
        $passkey = config('services.mpesa.passkey');
        $callbackUrl = config('services.mpesa.callback_url');

        if (! $shortcode || ! $passkey || ! $callbackUrl) {
            throw new RuntimeException(
                'M-Pesa shortcode, passkey or callback URL is missing.'
            );
        }

        $phoneNumber = $this->formatPhoneNumber($phoneNumber);

        $timestamp = now('Africa/Nairobi')->format('YmdHis');

        $password = base64_encode(
            $shortcode.$passkey.$timestamp
        );

        $token = $this->getAccessToken();

        $payload = [
            'BusinessShortCode' => $shortcode,
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => config(
                'services.mpesa.transaction_type'
            ),
            'Amount' => (int) ceil($amount),
            'PartyA' => $phoneNumber,
            'PartyB' => $shortcode,
            'PhoneNumber' => $phoneNumber,
            'CallBackURL' => $callbackUrl,
            'AccountReference' => $accountReference,
            'TransactionDesc' => $description,
        ];

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(30)
            ->post(
                $this->baseUrl().'/mpesa/stkpush/v1/processrequest',
                $payload
            );

        if (! $response->successful()) {
            Log::error('Daraja STK Push request failed.', [
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            throw new RuntimeException(
                'Safaricom could not process the STK Push request.'
            );
        }

        $result = $response->json();

        if (empty($result['CheckoutRequestID'])) {
            throw new RuntimeException(
                $result['errorMessage'] ?? 'STK Push request was not accepted.'
            );
        }

        return $result;
    }

    /**
     * Query the status of an existing M-Pesa STK Push transaction.
     *
     * @return array<string, mixed>
     */
    public function stkPushQuery(string $checkoutRequestId): array
    {
        $shortcode = config('services.mpesa.shortcode');
        $passkey = config('services.mpesa.passkey');

        if (! $shortcode || ! $passkey) {
            throw new RuntimeException(
                'M-Pesa shortcode or passkey is missing.'
            );
        }

        $timestamp = now('Africa/Nairobi')->format('YmdHis');
        $password = base64_encode($shortcode.$passkey.$timestamp);
        $token = $this->getAccessToken();

        $response = Http::withToken($token)
            ->acceptJson()
            ->timeout(20)
            ->post(
                $this->baseUrl().'/mpesa/stkpushquery/v1/query',
                [
                    'BusinessShortCode' => $shortcode,
                    'Password' => $password,
                    'Timestamp' => $timestamp,
                    'CheckoutRequestID' => $checkoutRequestId,
                ]
            );

        if (! $response->successful()) {
            Log::warning('Daraja STK Push query failed.', [
                'checkout_request_id' => $checkoutRequestId,
                'status' => $response->status(),
                'response' => $response->json(),
            ]);

            throw new RuntimeException('Unable to query STK Push status.');
        }

        return $response->json() ?? [];
    }

    /**
     * Normalize Kenyan phone numbers to 254XXXXXXXXX.
     */
    private function formatPhoneNumber(string $phone): string
    {
        $phone = preg_replace('/\D+/', '', $phone);

        if (str_starts_with($phone, '0')) {
            $phone = '254'.substr($phone, 1);
        } elseif (str_starts_with($phone, '7') ||
                  str_starts_with($phone, '1')) {
            $phone = '254'.$phone;
        }

        if (! preg_match('/^254[17]\d{8}$/', $phone)) {
            throw new RuntimeException(
                'Please provide a valid Kenyan mobile number.'
            );
        }

        return $phone;
    }
}

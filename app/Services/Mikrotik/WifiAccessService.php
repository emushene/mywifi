<?php

namespace App\Services\Mikrotik;

use App\Models\Payment;
use App\Models\Router;
use App\Models\WifiSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class WifiAccessService
{
    public function __construct(
        private MikrotikService $mikrotik
    ) {}

    /**
     * Provision HotSpot access for a confirmed payment.
     */
    public function provision(Payment $payment): WifiSession
    {
        return DB::transaction(function () use ($payment) {

            $payment = Payment::with('package')
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($payment->status !== 'paid') {
                throw new RuntimeException(
                    'Cannot provision access for an unpaid payment.'
                );
            }

            $existing = WifiSession::where(
                'payment_id',
                $payment->id
            )->first();

            if ($existing) {
                if (in_array($existing->status, [
                    'provisioning',
                    'provisioned',
                    'active',
                ], true)) {
                    return $existing;
                }

                throw new RuntimeException(
                    'This payment already has a failed Wi-Fi session.'
                );
            }

            $package = $payment->package;

            if (! $package || ! $package->is_active) {
                throw new RuntimeException(
                    'The purchased package is unavailable.'
                );
            }

            $router = Router::where(
                'location_id',
                $payment->location_id
            )
                ->where('is_active', true)
                ->first();

            if (! $router) {
                throw new RuntimeException(
                    'No active router is configured for this location.'
                );
            }

            return WifiSession::create([
                'payment_id' => $payment->id,
                'router_id' => $router->id,
                'package_id' => $package->id,
                'phone_number' => $payment->phone_number,
                'device_mac' => $payment->device_mac,
                'router_ip' => $router->host,
                'hotspot_username' => 'mw'.Str::lower(
                    Str::random(16)
                ),
                'hotspot_password' => Str::random(40),
                'status' => 'provisioning',
            ]);
        });
    }

    /**
     * Create the account on the selected MikroTik router.
     */
    public function authorize(WifiSession $session): WifiSession
    {
        $session->refresh();

        if (in_array($session->status, [
            'provisioned',
            'active',
        ], true)) {
            return $session;
        }

        if ($session->status !== 'provisioning') {
            throw new RuntimeException(
                'The Wi-Fi session is not ready for authorization.'
            );
        }

        $payment = $session->payment;

        if (! $payment || $payment->status !== 'paid') {
            throw new RuntimeException(
                'Payment confirmation is required.'
            );
        }

        $router = $session->router;
        $package = $session->package;

        if (! $router || ! $package) {
            throw new RuntimeException(
                'Router or package information is missing.'
            );
        }

        if ($router->isPullMode()) {
            return $session;
        }

        try {
            $routerUser = $this->mikrotik->createHotspotUser(
                $router,
                $package,
                $session->hotspot_username,
                $session->hotspot_password
            );

            $session->update([
                'router_user_id' => $routerUser['.id'] ?? null,
                'status' => 'provisioned',
                'authorized_at' => now(),
                'last_error' => null,
                'metadata' => array_merge(
                    $session->metadata ?? [],
                    [
                        'account_provisioned_at' => now()->toISOString(),
                    ]
                ),
            ]);

            return $session->fresh();

        } catch (Throwable $exception) {
            $session->update([
                'status' => 'failed',
                'last_error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }

    /**
     * Start package validity after verifying the customer's first connection.
     */
    public function activateOnFirstLogin(WifiSession $session): WifiSession
    {
        $session->refresh();

        // Never restart the countdown for an already activated session.
        if ($session->status === 'active') {
            return $session;
        }

        if ($session->status !== 'provisioned') {
            throw new RuntimeException(
                'Only a provisioned Wi-Fi session can be activated.'
            );
        }

        $router = $session->router;
        $package = $session->package;

        if (! $router || ! $package) {
            throw new RuntimeException(
                'Router or package information is missing.'
            );
        }

        if ($router->isPullMode()) {
            return $session;
        }

        if (! $package->is_active || $package->validity_minutes <= 0) {
            throw new RuntimeException(
                'The Wi-Fi package is inactive or has invalid validity.'
            );
        }

        $activeSession = null;

        if (! $router->isPullMode()) {
            // Verify that this account is genuinely connected to the router.
            $activeSession = $this->mikrotik->getActiveHotspotSession(
                $router,
                $session->hotspot_username
            );

            if (! $activeSession) {
                throw new RuntimeException(
                    'The customer is not connected to the HotSpot.'
                );
            }
        }

        $startedAt = now();

        $session->update([
            'status' => 'active',
            'started_at' => $startedAt,
            'expires_at' => $startedAt->copy()->addMinutes(
                $package->validity_minutes
            ),
            'device_mac' => $activeSession['mac-address'] ?? $session->device_mac,
            'last_error' => null,
            'metadata' => array_merge(
                $session->metadata ?? [],
                [
                    'first_login_at' => $startedAt->toISOString(),
                    'router_address' => $activeSession['address'] ?? null,
                    'router_mac_address' => $activeSession['mac-address'] ?? null,
                ]
            ),
        ]);

        return $session->fresh();
    }

    /**
     * Disconnect and remove sessions whose access has expired.
     */
    public function expireDueSessions(): int
    {
        $sessions = WifiSession::whereIn('status', [
            'active',
            'provisioned',
        ])
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->get();

        $expired = 0;

        foreach ($sessions as $session) {
            try {
                $router = $session->router;

                if (! $router) {
                    throw new RuntimeException(
                        'Router is unavailable for this session.'
                    );
                }

                if ($router->isPullMode()) {
                    $session->update([
                        'status' => 'expiring',
                        'last_error' => null,
                    ]);

                    $expired++;

                    continue;
                }

                $this->mikrotik->disconnectHotspotUser(
                    $router,
                    $session->hotspot_username
                );

                $this->mikrotik->removeHotspotUser(
                    $router,
                    $session->hotspot_username
                );

                $session->update([
                    'status' => 'expired',
                    'disconnected_at' => now(),
                    'last_error' => null,
                ]);

                $expired++;

            } catch (Throwable $exception) {
                $session->update([
                    'last_error' => $exception->getMessage(),
                ]);
            }
        }

        return $expired;
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WifiSession;
use App\Services\Mikrotik\MikrotikService;
use App\Services\Mikrotik\WifiAccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class SessionController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $search = trim((string) $request->query('q', ''));

        $sessions = WifiSession::with(['router.location', 'package', 'payment'])
            ->when(
                in_array($status, ['provisioning', 'provisioned', 'active', 'expiring', 'expired', 'failed'], true),
                fn ($query) => $query->where('status', $status)
            )
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('phone_number', 'like', "%{$search}%")
                        ->orWhere('hotspot_username', 'like', "%{$search}%")
                        ->orWhere('device_mac', 'like', "%{$search}%")
                        ->orWhereHas('payment', fn ($p) => $p->where('mpesa_receipt_number', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'active_count' => WifiSession::where('status', 'active')->count(),
            'provisioned_count' => WifiSession::where('status', 'provisioned')->count(),
            'expired_count' => WifiSession::where('status', 'expired')->count(),
            'failed_count' => WifiSession::where('status', 'failed')->count(),
            'stale_expiring_count' => WifiSession::where('status', 'expiring')
                ->where('updated_at', '<=', now()->subMinutes(2))
                ->count(),
        ];

        return view('admin.sessions.index', compact('sessions', 'summary', 'status', 'search'));
    }

    public function disconnect(
        WifiSession $session,
        WifiAccessService $wifiAccess
    ): RedirectResponse {
        try {
            $updated = $wifiAccess->disconnectSession($session);

            $message = $updated->status === 'expiring'
                ? 'Disconnect queued. The router will drop this customer on its next sync.'
                : 'Customer disconnected and removed from the router.';

            return redirect()
                ->route('admin.sessions.index')
                ->with('success', $message);
        } catch (Throwable $exception) {
            report($exception);

            $session->update([
                'last_error' => $exception->getMessage(),
            ]);

            return redirect()
                ->route('admin.sessions.index')
                ->with('error', 'Failed to disconnect customer session: '.$exception->getMessage());
        }
    }

    public function resetDeviceMac(
        WifiSession $session,
        MikrotikService $mikrotik
    ): RedirectResponse {
        try {
            $router = $session->router;

            if ($router && ! $router->isPullMode() && $session->hotspot_username) {
                $mikrotik->clearHotspotUserMac($router, $session->hotspot_username);
            }

            $session->update([
                'device_mac' => null,
                'metadata' => array_merge($session->metadata ?? [], [
                    'mac_locked_on_router' => false,
                    'mac_reset_at' => now()->toISOString(),
                ]),
            ]);

            return redirect()
                ->route('admin.sessions.index')
                ->with('success', 'Device MAC binding cleared. The next device to log in will be bound to this session.');
        } catch (Throwable $exception) {
            report($exception);

            return redirect()
                ->route('admin.sessions.index')
                ->with('error', 'Failed to reset device MAC: '.$exception->getMessage());
        }
    }
}

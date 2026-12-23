<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WifiSession;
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

        $sessions = WifiSession::with(['router.location', 'package', 'payment'])
            ->when(
                in_array($status, ['provisioning', 'provisioned', 'active', 'expiring', 'expired', 'failed'], true),
                fn ($query) => $query->where('status', $status)
            )
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'active_count' => WifiSession::where('status', 'active')->count(),
            'provisioned_count' => WifiSession::where('status', 'provisioned')->count(),
            'expired_count' => WifiSession::where('status', 'expired')->count(),
            'failed_count' => WifiSession::where('status', 'failed')->count(),
        ];

        return view('admin.sessions.index', compact('sessions', 'summary', 'status'));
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
}

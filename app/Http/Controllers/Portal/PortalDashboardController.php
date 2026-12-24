<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\Router;
use App\Models\WifiSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalDashboardController extends Controller
{
    public function index(Request $request): View
    {
        $organization = $request->user()->organization;
        $organizationId = $organization->id;

        $locations = $organization->locations()
            ->withCount(['routers', 'packages'])
            ->orderBy('name')
            ->get();

        $routers = Router::query()
            ->whereHas('location', fn ($query) => $query->where('organization_id', $organizationId))
            ->with('location')
            ->latest()
            ->limit(5)
            ->get();

        $activeSessions = WifiSession::query()
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->whereHas('payment.location', fn ($query) => $query->where('organization_id', $organizationId))
            ->count();

        $recentPayments = Payment::query()
            ->whereHas('location', fn ($query) => $query->where('organization_id', $organizationId))
            ->with(['location', 'package'])
            ->latest()
            ->limit(5)
            ->get();

        return view('portal.dashboard', compact(
            'organization',
            'locations',
            'routers',
            'activeSessions',
            'recentPayments'
        ));
    }
}

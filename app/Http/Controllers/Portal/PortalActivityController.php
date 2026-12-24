<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\WifiSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PortalActivityController extends Controller
{
    public function sessions(Request $request): View
    {
        $sessions = WifiSession::query()
            ->whereHas('payment.location', fn ($query) => $query->where('organization_id', $request->user()->organization_id))
            ->with(['payment.location', 'package', 'router'])
            ->latest()
            ->paginate(20);

        return view('portal.activity.sessions', compact('sessions'));
    }

    public function payments(Request $request): View
    {
        abort_unless($request->user()->hasOrganizationRole('owner', 'manager'), 403);

        $payments = Payment::query()
            ->whereHas('location', fn ($query) => $query->where('organization_id', $request->user()->organization_id))
            ->with(['location', 'package'])
            ->latest()
            ->paginate(20);

        return view('portal.activity.payments', compact('payments'));
    }
}

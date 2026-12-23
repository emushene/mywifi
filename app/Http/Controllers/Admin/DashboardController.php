<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\WifiSession;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'locations' => Location::count(),
            'routers' => Router::count(),
            'active_routers' => Router::where('is_active', true)->count(),
            'online_routers' => Router::where('is_active', true)->where('vpn_status', 'connected')->count(),
            'packages' => Package::count(),
            'active_packages' => Package::where('is_active', true)->count(),
            'customers' => Payment::where('status', 'paid')->distinct('phone_number')->count('phone_number'),
            'active_sessions' => WifiSession::where('status', 'active')->count(),
            'revenue_today' => (float) Payment::where('status', 'paid')->whereDate('paid_at', today())->sum('amount'),
            'revenue_total' => (float) Payment::where('status', 'paid')->sum('amount'),
        ];

        return view('admin.dashboard', compact('stats'));
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\WifiSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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

        $alerts = [
            'offline_routers' => Router::where('is_active', true)->where('vpn_status', 'disconnected')->count(),
            'failed_sessions' => WifiSession::where('status', 'failed')->count(),
            'stale_expiring' => WifiSession::where('status', 'expiring')->where('updated_at', '<=', now()->subMinutes(2))->count(),
            'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
        ];

        return view('admin.dashboard', compact('stats', 'alerts'));
    }
}

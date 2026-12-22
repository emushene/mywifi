<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Package;
use App\Models\Router;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $stats = [
            'locations' => Location::count(),
            'routers' => Router::count(),
            'active_routers' => Router::where('is_active', true)->count(),
            'packages' => Package::count(),
            'active_packages' => Package::where('is_active', true)->count(),
        ];

        return view('admin.dashboard', compact('stats'));
    }
}

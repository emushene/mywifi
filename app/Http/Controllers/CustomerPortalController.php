<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    public function index(Request $request): View
    {
        $packages = Package::with('location')
            ->where('is_active', true)
            ->whereHas('location', function ($query) {
                $query->where('is_active', true);
            })
            ->orderBy('price')
            ->get();

        $deviceMac = $request->query('mac');
        $hotspotLoginUrl = $request->query('link-login-only')
            ?: $request->query('link-login')
            ?: $request->query('link_login');
        $redirectAfterLoginUrl = $request->query('link-orig')
            ?: $request->query('link_orig');

        return view('customer.portal', compact(
            'packages',
            'deviceMac',
            'hotspotLoginUrl',
            'redirectAfterLoginUrl'
        ));
    }
}

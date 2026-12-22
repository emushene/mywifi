<?php

namespace App\Http\Controllers;

use App\Models\Package;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    public function index(): View
    {
        $packages = Package::with('location')
            ->where('is_active', true)
            ->whereHas('location', function ($query) {
                $query->where('is_active', true);
            })
            ->orderBy('price')
            ->get();

        return view('customer.portal', compact('packages'));
    }
}

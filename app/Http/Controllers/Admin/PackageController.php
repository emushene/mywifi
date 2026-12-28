<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Services\Mikrotik\MikrotikService;
use App\Services\Mikrotik\RouterOnboardingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PackageController extends Controller
{
    public function index(): View
    {
        $packages = Package::with('location')
            ->latest()
            ->paginate(10);

        return view('admin.packages.index', compact('packages'));
    }

    public function create(): View
    {
        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.packages.create', compact('locations'));
    }

    public function store(
        Request $request,
        MikrotikService $mikrotik,
        RouterOnboardingService $onboarding
    ): RedirectResponse {
        $validated = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1'],
            'validity_minutes' => ['required', 'integer', 'min:1'],
            'download_speed' => ['required', 'integer', 'min:1'],
            'upload_speed' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);

        $package = Package::create($validated);
        $this->syncApiRoutersForPackage($package, $mikrotik, $onboarding);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Package created successfully.');
    }

    public function edit(Package $package): View
    {
        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.packages.edit', compact('package', 'locations'));
    }

    public function update(
        Request $request,
        Package $package,
        MikrotikService $mikrotik,
        RouterOnboardingService $onboarding
    ): RedirectResponse {
        $validated = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'integer', 'min:1'],
            'validity_minutes' => ['required', 'integer', 'min:1'],
            'download_speed' => ['required', 'integer', 'min:1'],
            'upload_speed' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);

        $package->update($validated);
        $this->syncApiRoutersForPackage($package, $mikrotik, $onboarding);

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Package updated successfully.');
    }

    public function destroy(Package $package): RedirectResponse
    {
        $inUse = $package->wifiSessions()->exists()
            || Payment::where('package_id', $package->id)->exists();

        if ($inUse) {
            return redirect()
                ->route('admin.packages.index')
                ->with('error', 'This package has payment or session history and cannot be deleted. Edit it and set it to inactive instead.');
        }

        $package->delete();

        return redirect()
            ->route('admin.packages.index')
            ->with('success', 'Package deleted successfully.');
    }

    private function syncApiRoutersForPackage(
        Package $package,
        MikrotikService $mikrotik,
        RouterOnboardingService $onboarding
    ): void {
        if (! $package->is_active) {
            return;
        }

        $routers = Router::where('location_id', $package->location_id)
            ->where('connection_mode', 'api')
            ->where('is_active', true)
            ->get();

        foreach ($routers as $router) {
            try {
                $mikrotik->ensurePackageProfile(
                    $router,
                    $package,
                    $onboarding->buildOnLoginScript($router)
                );
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }
}

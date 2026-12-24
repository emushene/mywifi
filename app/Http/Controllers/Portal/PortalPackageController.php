<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Package;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalPackageController extends Controller
{
    public function index(Request $request): View
    {
        $packages = Package::query()
            ->whereHas('location', fn ($query) => $query->where('organization_id', $request->user()->organization_id))
            ->with('location')
            ->latest()
            ->paginate(15);

        return view('portal.packages.index', compact('packages'));
    }

    public function create(Request $request): View
    {
        $this->ensureCanManage($request);

        return view('portal.packages.form', [
            'package' => new Package,
            'locations' => $this->locations($request),
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request);
        $validated = $request->validate($this->packageRules());
        $location = $this->activeLocation($request, (int) $validated['location_id']);

        $location->packages()->create($validated);

        return redirect()
            ->route('portal.packages.index')
            ->with('success', 'Wi-Fi package created successfully.');
    }

    public function edit(Request $request, int $packageId): View
    {
        $this->ensureCanManage($request);
        $package = $this->scopedPackage($request, $packageId);

        return view('portal.packages.form', [
            'package' => $package,
            'locations' => $this->locations($request),
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, int $packageId): RedirectResponse
    {
        $this->ensureCanManage($request);
        $package = $this->scopedPackage($request, $packageId);
        $validated = $request->validate($this->packageRules());
        $this->activeLocation($request, (int) $validated['location_id']);

        $package->update($validated);

        return redirect()
            ->route('portal.packages.index')
            ->with('success', 'Wi-Fi package updated successfully.');
    }

    private function packageRules(): array
    {
        return [
            'location_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0'],
            'validity_minutes' => ['required', 'integer', 'min:1'],
            'download_speed' => ['required', 'integer', 'min:1'],
            'upload_speed' => ['required', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    private function locations(Request $request): Collection
    {
        return $request->user()->organization
            ->locations()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    private function activeLocation(Request $request, int $locationId): Location
    {
        $location = $request->user()->organization->locations()
            ->where('is_active', true)
            ->find($locationId);

        if (! $location) {
            throw ValidationException::withMessages([
                'location_id' => 'Choose an active location in your organization.',
            ]);
        }

        return $location;
    }

    private function scopedPackage(Request $request, int $packageId): Package
    {
        return Package::query()
            ->whereHas('location', fn ($query) => $query->where('organization_id', $request->user()->organization_id))
            ->findOrFail($packageId);
    }

    private function ensureCanManage(Request $request): void
    {
        abort_unless($request->user()->hasOrganizationRole('owner', 'manager'), 403);
    }
}

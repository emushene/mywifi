<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PortalLocationController extends Controller
{
    public function index(Request $request): View
    {
        $locations = $request->user()->organization
            ->locations()
            ->withCount(['routers', 'packages'])
            ->orderBy('name')
            ->paginate(15);

        return view('portal.locations.index', compact('locations'));
    }

    public function create(Request $request): View
    {
        $this->ensureCanManage($request);

        return view('portal.locations.form', [
            'location' => new Location,
            'isEditing' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request);

        $validated = $request->validate($this->locationRules());
        $request->user()->organization->locations()->create([
            ...$validated,
            'code' => Str::upper(Str::random(10)),
            'is_active' => true,
        ]);

        return redirect()
            ->route('portal.locations.index')
            ->with('success', 'Location created successfully.');
    }

    public function edit(Request $request, int $locationId): View
    {
        $this->ensureCanManage($request);
        $location = $request->user()->organization->locations()->findOrFail($locationId);

        return view('portal.locations.form', [
            'location' => $location,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, int $locationId): RedirectResponse
    {
        $this->ensureCanManage($request);
        $location = $request->user()->organization->locations()->findOrFail($locationId);
        $location->update($request->validate([
            ...$this->locationRules(),
            'is_active' => ['required', 'boolean'],
        ]));

        return redirect()
            ->route('portal.locations.index')
            ->with('success', 'Location updated successfully.');
    }

    private function locationRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_email' => ['nullable', 'email', 'max:255'],
        ];
    }

    private function ensureCanManage(Request $request): void
    {
        abort_unless($request->user()->hasOrganizationRole('owner', 'manager'), 403);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Router;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RouterController extends Controller
{
    public function index(): View
    {
        $routers = Router::with('location')
            ->latest()
            ->paginate(10);

        return view('admin.routers.index', compact('routers'));
    }

    public function create(): View
    {
        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.routers.create', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:255'],
            'host' => ['required', 'string', 'max:255'],
            'api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'use_ssl' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'model' => ['nullable', 'string', 'max:255'],
        ]);

        Router::create($validated);

        return redirect()
            ->route('admin.routers.index')
            ->with('success', 'Router added successfully.');
    }

    public function edit(Router $router): View
    {
        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.routers.edit', compact('router', 'locations'));
    }

    public function update(Request $request, Router $router): RedirectResponse
    {
        $validated = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'name' => ['required', 'string', 'max:255'],
            'host' => ['required', 'string', 'max:255'],
            'api_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'username' => ['required', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'use_ssl' => ['required', 'boolean'],
            'is_active' => ['required', 'boolean'],
            'model' => ['nullable', 'string', 'max:255'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $router->update($validated);

        return redirect()
            ->route('admin.routers.index')
            ->with('success', 'Router updated successfully.');
    }

    public function destroy(Router $router): RedirectResponse
    {
        $router->delete();

        return redirect()
            ->route('admin.routers.index')
            ->with('success', 'Router deleted successfully.');
    }
}

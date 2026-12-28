<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterOnboardingToken;
use App\Services\Mikrotik\RouterConnectionService;
use App\Services\Mikrotik\RouterOnboardingService;
use App\Services\Mikrotik\RouterProvisioningService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class RouterController extends Controller
{
    public function index(): View
    {
        $routers = Router::with('location')
            ->latest()
            ->paginate(10);

        $locations = Location::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('admin.routers.index', compact('routers', 'locations'));
    }

    public function quickOnboard(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'router_name' => ['nullable', 'string', 'max:255'],
        ]);

        $token = RouterOnboardingToken::create([
            'location_id' => $validated['location_id'],
            'router_name' => $validated['router_name'] ?: null,
            'token' => Str::random(32),
            'webhook_secret' => Str::random(40),
            'expires_at' => now()->addHours(2),
        ]);

        $bootstrapUrl = route('mikrotik.bootstrap', ['token' => $token->token]);
        $command = "/tool fetch url=\"{$bootstrapUrl}\" dst-path=mywifi-onboard.rsc; :delay 1s; /import mywifi-onboard.rsc";

        return redirect()
            ->route('admin.routers.index')
            ->with('quick_onboard_command', $command)
            ->with('success', 'One-line onboarding command generated. Paste it into your MikroTik WinBox Terminal.');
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
            'vpn_public_key' => ['nullable', 'string', 'max:255'],
            'hotspot_server' => ['nullable', 'string', 'max:255'],
            'hotspot_interface' => ['nullable', 'string', 'max:255'],
            'hotspot_url' => ['nullable', 'url', 'max:255'],
        ]);

        $validated['connection_mode'] = 'api';
        $validated['vpn_status'] = 'pending';
        $validated['webhook_secret'] = Str::random(40);
        $validated['onboarding_status'] = 'pending';

        $router = Router::create($validated);

        return redirect()
            ->route('admin.routers.show', $router)
            ->with('success', 'Router saved. Follow the onboarding steps below to connect and provision it.');
    }

    public function show(
        Router $router,
        RouterOnboardingService $onboarding,
        RouterProvisioningService $provisioning
    ): View {
        $router->load([
            'location',
            'wifiSessions' => fn ($query) => $query->latest()->limit(10),
        ]);

        $packages = Package::where('location_id', $router->location_id)
            ->where('is_active', true)
            ->orderBy('price')
            ->get();

        $setupScript = $onboarding->generateSetupScript($router);
        $networkConfigScript = $provisioning->generateNetworkConfigScript($router);
        $onLoginScript = $onboarding->buildOnLoginScript($router);
        $appHost = $onboarding->appHost();

        return view('admin.routers.show', compact(
            'router',
            'packages',
            'setupScript',
            'networkConfigScript',
            'onLoginScript',
            'appHost'
        ));
    }

    public function downloadPortalHtml(
        Router $router,
        RouterProvisioningService $provisioning
    ): Response {
        $html = $provisioning->generateCaptivePortalHtml($router);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="login.html"',
        ]);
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
            'vpn_public_key' => ['nullable', 'string', 'max:255'],
            'hotspot_server' => ['nullable', 'string', 'max:255'],
            'hotspot_interface' => ['nullable', 'string', 'max:255'],
            'hotspot_url' => ['nullable', 'url', 'max:255'],
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $router->update($validated);

        return redirect()
            ->route('admin.routers.show', $router)
            ->with('success', 'Router updated successfully.');
    }

    public function destroy(Router $router): RedirectResponse
    {
        $router->delete();

        return redirect()
            ->route('admin.routers.index')
            ->with('success', 'Router deleted successfully.');
    }

    public function testConnection(
        Router $router,
        RouterConnectionService $connectionService
    ): RedirectResponse {
        if ($router->isPullMode()) {
            $status = $router->last_connected_at
                ? 'Last synced '.$router->last_connected_at->diffForHumans().'.'
                : 'Waiting for first 10-second sync from the router.';

            return redirect()
                ->back()
                ->with('success', 'This router uses CGNAT Pull Mode (no inbound API connection needed). '.$status);
        }
        try {
            $result = $connectionService->test($router);

            $router->update([
                'identity' => $result['identity'],
                'model' => $result['model'],
                'routeros_version' => $result['version'],
                'architecture' => $result['architecture'],
                'vpn_status' => 'connected',
                'vpn_last_handshake_at' => now(),
                'onboarding_status' => $router->isOnboarded() ? 'onboarded' : 'connected',
                'last_connected_at' => now(),
                'last_connection_error' => null,
            ]);

            return redirect()
                ->back()
                ->with('router_diagnostics', $result)
                ->with('success', "Connected successfully to {$result['identity']} (RouterOS {$result['version']}).");
        } catch (Throwable $exception) {
            report($exception);

            $router->update([
                'vpn_status' => 'disconnected',
                'last_connection_error' => 'Connection failed. Check VPN tunnel, router reachability, and API credentials.',
            ]);

            return redirect()
                ->back()
                ->with('error', 'Router connection failed. Check the router IP, API port, firewall and credentials.');
        }
    }

    public function provision(
        Router $router,
        RouterOnboardingService $onboarding
    ): RedirectResponse {
        if ($router->isPullMode()) {
            return redirect()
                ->route('admin.routers.show', $router)
                ->with('success', 'Pull-mode routers sync packages and sessions automatically every 10 seconds.');
        }
        try {
            $summary = $onboarding->provision($router);

            return redirect()
                ->route('admin.routers.show', $router)
                ->with('router_diagnostics', $summary['diagnostics'])
                ->with('success', "Router onboarded! Synced {$summary['synced_packages']} package profile(s) and verified HotSpot configuration.");
        } catch (Throwable $exception) {
            report($exception);

            $router->update([
                'last_connection_error' => 'Provisioning failed: '.$exception->getMessage(),
            ]);

            return redirect()
                ->route('admin.routers.show', $router)
                ->with('error', 'Router provisioning failed. Verify API permissions and HotSpot setup on the router.');
        }
    }

    public function regenerateSecret(Router $router): RedirectResponse
    {
        $newSecret = Str::random(40);
        $router->update([
            'webhook_secret' => $newSecret,
        ]);

        $redirect = redirect()
            ->route('admin.routers.show', $router);

        if ($router->isPullMode()) {
            $token = RouterOnboardingToken::where('router_id', $router->id)->latest()->first();
            if ($token) {
                $syncUrl = route('mikrotik.sync', ['token' => $token->token]);
                $mode = str_starts_with($syncUrl, 'https://') ? 'https' : 'http';
                $syncScriptBody = "/tool fetch mode={$mode} url=\\\"{$syncUrl}\\\" http-header-field=\\\"X-Router-Secret: {$newSecret}\\\" dst-path=mywifi-sync.rsc; :delay 1s; :if ([:len [/file find name=\\\"mywifi-sync.rsc\\\"]] > 0) do={ /import mywifi-sync.rsc; /file remove mywifi-sync.rsc }";
                $command = "/system script set [find name=\"mywifi-sync\"] source=\"{$syncScriptBody}\"";

                return $redirect
                    ->with('rotated_sync_command', $command)
                    ->with('success', 'Webhook secret rotated. Paste the updated sync command below into your pull-mode router.');
            }
        }

        return $redirect
            ->with('success', 'Webhook secret rotated. Re-provision the router to update its HotSpot profiles.');
    }
}

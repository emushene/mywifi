<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Models\RouterOnboardingToken;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalRouterController extends Controller
{
    public function index(Request $request): View
    {
        $routers = Router::query()
            ->whereHas('location', fn ($query) => $query->where('organization_id', $request->user()->organization_id))
            ->with('location')
            ->latest()
            ->paginate(15);

        return view('portal.routers.index', compact('routers'));
    }

    public function create(Request $request): View
    {
        $this->ensureCanManage($request);
        $locations = $request->user()->organization
            ->locations()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('portal.routers.create', compact('locations'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureCanManage($request);
        $validated = $request->validate([
            'location_id' => ['required', 'integer'],
            'router_name' => ['nullable', 'string', 'max:255'],
        ]);

        $location = $request->user()->organization
            ->locations()
            ->where('is_active', true)
            ->find($validated['location_id']);

        if (! $location) {
            throw ValidationException::withMessages([
                'location_id' => 'Choose an active location in your organization.',
            ]);
        }

        $token = RouterOnboardingToken::create([
            'location_id' => $location->id,
            'router_name' => $validated['router_name'] ?: null,
            'token' => Str::random(32),
            'webhook_secret' => Str::random(40),
            'expires_at' => now()->addHours(2),
        ]);

        $bootstrapUrl = route('mikrotik.bootstrap', ['token' => $token->token]);
        $command = "/tool fetch url=\"{$bootstrapUrl}\" dst-path=mywifi-onboard.rsc; :delay 1s; /import mywifi-onboard.rsc";

        return redirect()
            ->route('portal.routers.index')
            ->with('quick_onboard_command', $command)
            ->with('success', 'Temporary router setup command generated. Paste it into the MikroTik terminal within two hours.');
    }

    public function show(Request $request, int $routerId): View
    {
        $router = Router::query()
            ->whereHas('location', fn ($query) => $query->where('organization_id', $request->user()->organization_id))
            ->with('location')
            ->findOrFail($routerId);

        $activeSessions = $router->wifiSessions()
            ->where('status', 'active')
            ->where('expires_at', '>', now())
            ->count();

        return view('portal.routers.show', compact('router', 'activeSessions'));
    }

    private function ensureCanManage(Request $request): void
    {
        abort_unless($request->user()->hasOrganizationRole('owner', 'manager'), 403);
    }
}

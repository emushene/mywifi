@extends('layouts.admin')

@section('title', $router->name . ' · Onboarding')
@section('heading', $router->name)
@section('description', 'Complete the onboarding steps below to connect this MikroTik router, verify HotSpot readiness, and sync package profiles.')

@section('actions')
    <div class="flex flex-wrap gap-3">
        <a class="button-secondary" href="{{ route('admin.routers.edit', $router) }}">Edit settings</a>
        <a class="button-secondary" href="{{ route('admin.routers.index') }}">All routers</a>
    </div>
@endsection

@section('content')
    @php
        $statusBadge = match ($router->onboarding_status) {
            'onboarded' => 'bg-emerald-100 text-emerald-900',
            'connected' => 'bg-amber-100 text-amber-900',
            default => 'bg-slate-100 text-slate-700',
        };
        $statusLabel = match ($router->onboarding_status) {
            'onboarded' => 'Onboarded',
            'connected' => 'API Connected',
            default => 'Pending Setup',
        };
        $diagnostics = session('router_diagnostics');
    @endphp

    <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-3">
        <div class="flex items-center gap-3 rounded-xl px-3 py-2 {{ $router->onboarding_status !== 'pending' ? 'bg-emerald-50 text-emerald-900' : 'bg-brand-50 text-brand-950' }}">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $router->onboarding_status !== 'pending' ? 'bg-emerald-600 text-white' : 'bg-brand-900 text-white' }}">1</span>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider">Prepare router</p>
                <p class="text-xs opacity-80">Run Terminal script</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-xl px-3 py-2 {{ in_array($router->onboarding_status, ['connected', 'onboarded'], true) ? 'bg-emerald-50 text-emerald-900' : 'bg-slate-50 text-slate-600' }}">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ in_array($router->onboarding_status, ['connected', 'onboarded'], true) ? 'bg-emerald-600 text-white' : 'bg-slate-300 text-slate-700' }}">2</span>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider">Test connection</p>
                <p class="text-xs opacity-80">{{ $router->last_connected_at ? 'Verified' : 'Verify API access' }}</p>
            </div>
        </div>
        <div class="flex items-center gap-3 rounded-xl px-3 py-2 {{ $router->isOnboarded() ? 'bg-emerald-50 text-emerald-900' : 'bg-slate-50 text-slate-600' }}">
            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $router->isOnboarded() ? 'bg-emerald-600 text-white' : 'bg-slate-300 text-slate-700' }}">3</span>
            <div>
                <p class="text-xs font-bold uppercase tracking-wider">Sync packages</p>
                <p class="text-xs opacity-80">{{ $router->isOnboarded() ? 'Onboarded' : 'Push HotSpot profiles' }}</p>
            </div>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Onboarding status</p>
            <div class="mt-3 flex items-center gap-3">
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $statusBadge }}">{{ $statusLabel }}</span>
                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $router->is_active ? 'bg-brand-100 text-brand-900' : 'bg-slate-100 text-slate-600' }}">
                    {{ $router->is_active ? 'Active' : 'Inactive' }}
                </span>
            </div>
            <p class="mt-3 text-xs text-slate-500">
                @if($router->onboarded_at)
                    Onboarded {{ $router->onboarded_at->diffForHumans() }}
                @else
                    Not provisioned yet
                @endif
            </p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Hardware & RouterOS</p>
            <p class="mt-2 text-base font-bold text-brand-950">{{ $router->identity ?: 'Not detected yet' }}</p>
            <p class="mt-1 text-sm text-slate-600">
                {{ $router->model ?: 'Unknown model' }}
                @if($router->routeros_version)
                    · v{{ $router->routeros_version }}
                @endif
                @if($router->architecture)
                    ({{ $router->architecture }})
                @endif
            </p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">VPN & Connection</p>
            @php
                $vpnBadge = match ($router->vpn_status) {
                    'connected' => 'bg-emerald-100 text-emerald-900',
                    'disconnected' => 'bg-red-100 text-red-800',
                    default => 'bg-slate-100 text-slate-700',
                };
            @endphp
            <div class="mt-2 flex items-center gap-2">
                <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $vpnBadge }}">
                    VPN: {{ ucfirst($router->vpn_status ?? 'pending') }}
                </span>
            </div>
            @if($router->isPullMode())
                <p class="mt-2 text-sm font-semibold text-brand-950">CGNAT Pull Mode</p>
                <p class="mt-1 text-xs text-slate-600">
                    Location: {{ $router->location->name }} · Syncs every 10s
                </p>
            @else
                <p class="mt-2 text-sm font-semibold text-brand-950">{{ $router->host }}:{{ $router->api_port }}</p>
                <p class="mt-1 text-xs text-slate-600">
                    Location: {{ $router->location->name }} · {{ $router->use_ssl ? 'SSL' : 'Plain API' }}
                </p>
            @endif
            <p class="mt-1 text-xs text-slate-500">
                @if($router->last_connected_at)
                    Last seen {{ $router->last_connected_at->diffForHumans() }}
                @else
                    Never connected
                @endif
            </p>
        </section>
    </div>

    @if(session('rotated_sync_command'))
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm font-bold text-amber-950">Update pull-mode sync script on this router</p>
                <button class="rounded-lg bg-amber-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-800" type="button" data-copy-text="{{ session('rotated_sync_command') }}">Copy command</button>
            </div>
            <pre class="mt-3 overflow-x-auto rounded-xl bg-slate-950 p-3 text-xs text-emerald-300">{{ session('rotated_sync_command') }}</pre>
        </section>
    @endif

    @if($router->last_connection_error)
        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
            <p class="font-semibold">Last connection error</p>
            <p class="mt-1">{{ $router->last_connection_error }}</p>
        </div>
    @endif

    @if($router->isPullMode())
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 shadow-sm sm:p-7">
            <p class="text-xs font-bold uppercase tracking-wider text-emerald-800">CGNAT Pull Mode Active</p>
            <h2 class="mt-1 text-lg font-bold text-emerald-950">This router syncs automatically over HTTPS</h2>
            <p class="mt-1 text-sm text-emerald-900">
                No inbound ports or public IP are required. The router polls MyWiFi every 10 seconds to pick up new HotSpot packages, paid customer sessions, and expirations.
            </p>
        </section>
    @else
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-brand-700">Step 1</p>
                <h2 class="text-lg font-bold text-brand-950">Run this script in MikroTik WinBox Terminal</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Paste this into <strong>New Terminal</strong> on your MikroTik router. It enables the {{ $router->use_ssl ? 'Secure API (SSL)' : 'API' }} service, creates the API user (if needed), and allows customers to reach <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{{ $appHost }}</code> before logging in.
                </p>
            </div>
            <button
                class="button-secondary shrink-0"
                type="button"
                onclick="navigator.clipboard.writeText(document.getElementById('setupScript').value).then(() => { this.textContent = 'Copied!'; setTimeout(() => { this.textContent = 'Copy script'; }, 2000); })"
            >
                Copy script
            </button>
        </div>

        <textarea
            id="setupScript"
            class="mt-4 w-full rounded-xl border border-slate-300 bg-slate-950 p-4 font-mono text-xs leading-6 text-slate-100 focus:border-brand-700 focus:outline-none"
            rows="10"
            readonly
        >{{ $setupScript }}</textarea>

        <div class="mt-4 flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="text-xs text-slate-600">
                <span class="font-semibold text-slate-800">Router ID:</span> {{ $router->id }} ·
                <span class="font-semibold text-slate-800">Webhook URL:</span> <code>{{ route('mikrotik.hotspot.login') }}</code>
            </div>
            <form method="POST" action="{{ route('admin.routers.regenerate-secret', $router) }}" onsubmit="return confirm('Rotate this router webhook secret? You will need to re-provision the router afterwards.')">
                @csrf
                <button class="text-xs font-semibold text-brand-800 underline-offset-4 hover:underline" type="submit">
                    Rotate webhook secret
                </button>
            </form>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-brand-700">Step 2</p>
                <h2 class="text-lg font-bold text-brand-950">Verify API connection & HotSpot readiness</h2>
                <p class="mt-1 text-sm text-slate-600">Connects to the router over RouterOS API to inspect system identity, HotSpot servers, and walled-garden rules.</p>
            </div>
            <form method="POST" action="{{ route('admin.routers.test-connection', $router) }}">
                @csrf
                <button class="button-secondary w-full sm:w-auto" type="submit">Test connection</button>
            </form>
        </div>

        @if(is_array($diagnostics))
            <div class="mt-5 grid gap-4 border-t border-slate-200 pt-5 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Detected HotSpot servers</p>
                    @if(empty($diagnostics['hotspot_servers']))
                        <p class="mt-2 text-sm text-amber-800">No HotSpot servers found on this router yet. Configure a HotSpot server in RouterOS (<code class="text-xs">/ip hotspot setup</code>).</p>
                    @else
                        <ul class="mt-2 space-y-1 text-sm text-slate-700">
                            @foreach($diagnostics['hotspot_servers'] as $server)
                                <li>
                                    <span class="font-semibold">{{ $server['name'] }}</span>
                                    on <code class="text-xs">{{ $server['interface'] }}</code>
                                    ({{ $server['disabled'] ? 'Disabled' : 'Enabled' }})
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Walled garden ({{ $appHost }})</p>
                    <p class="mt-2 text-sm font-semibold {{ $diagnostics['walled_garden_configured'] ? 'text-emerald-800' : 'text-amber-800' }}">
                        {{ $diagnostics['walled_garden_configured'] ? 'Configured and enabled' : 'Not configured yet (will be added in Step 3)' }}
                    </p>
                </div>
                @if(! empty($diagnostics['hotspot_user_profiles']))
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:col-span-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Existing HotSpot user profiles (read-only inspection)</p>
                        <ul class="mt-2 grid gap-1 text-xs text-slate-700 sm:grid-cols-2">
                            @foreach($diagnostics['hotspot_user_profiles'] as $profile)
                                <li>
                                    <span class="font-semibold">{{ $profile['name'] }}</span>
                                    · Rate: <code>{{ $profile['rate_limit'] }}</code>
                                    · Shared: {{ $profile['shared_users'] }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-brand-700">Step 3</p>
                <h2 class="text-lg font-bold text-brand-950">Provision HotSpot profiles & walled garden</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Automatically adds <code class="rounded bg-slate-100 px-1.5 py-0.5 text-xs">{{ $appHost }}</code> to the router's walled garden and syncs all active packages for <strong>{{ $router->location->name }}</strong> with rate limits and the login webhook.
                </p>
            </div>
            <form method="POST" action="{{ route('admin.routers.provision', $router) }}">
                @csrf
                <button class="button-primary w-full sm:w-auto" type="submit">Provision & sync router</button>
            </form>
        </div>

        <div class="mt-5 border-t border-slate-200 pt-5">
            <h3 class="text-sm font-semibold text-slate-800">Active packages at {{ $router->location->name }} ({{ $packages->count() }})</h3>
            @if($packages->isEmpty())
                <p class="mt-2 text-sm text-slate-500">No active packages exist for this location yet. You can still provision the walled garden now and sync packages later.</p>
            @else
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach($packages as $package)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
                            <p class="font-semibold text-brand-950">{{ $package->name }}</p>
                            <p class="mt-1 text-xs text-slate-600">
                                Profile: <code>mywifi-package-{{ $package->id }}</code> · {{ $package->upload_speed }}M/{{ $package->download_speed }}M · {{ $package->formattedValidity() }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
    @endif

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-brand-700">Captive Portal Redirect</p>
                <h2 class="text-lg font-bold text-brand-950">Upload <code>login.html</code> to MikroTik</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Download this redirect file and drag it into WinBox → <strong>Files</strong> → <code>hotspot/login.html</code> (replacing the default page). Connecting devices will automatically open your MyWiFi payment portal.
                </p>
            </div>
            <a class="button-primary shrink-0" href="{{ route('admin.routers.portal-html', $router) }}">Download login.html</a>
        </div>

        <details class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4">
            <summary class="cursor-pointer text-sm font-semibold text-slate-800">Optional: LAN / DHCP / NAT / Walled Garden script</summary>
            <div class="mt-3 flex justify-end">
                <button
                    class="button-secondary"
                    type="button"
                    onclick="navigator.clipboard.writeText(document.getElementById('networkConfigScript').value).then(() => { this.textContent = 'Copied!'; setTimeout(() => { this.textContent = 'Copy script'; }, 2000); })"
                >
                    Copy script
                </button>
            </div>
            <textarea
                id="networkConfigScript"
                class="mt-3 w-full rounded-xl border border-slate-300 bg-slate-950 p-4 font-mono text-xs leading-6 text-slate-100 focus:outline-none"
                rows="10"
                readonly
            >{{ $networkConfigScript }}</textarea>
        </details>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-4 py-4 sm:px-6">
            <h2 class="font-semibold text-brand-950">Recent Wi-Fi sessions on this router</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] divide-y divide-slate-200">
                <thead>
                    <tr>
                        <th class="table-heading">Username</th>
                        <th class="table-heading">Phone</th>
                        <th class="table-heading">Status</th>
                        <th class="table-heading">Expires</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($router->wifiSessions as $session)
                        <tr>
                            <td class="table-cell font-mono text-xs">{{ $session->hotspot_username }}</td>
                            <td class="table-cell">{{ $session->phone_number }}</td>
                            <td class="table-cell">{{ ucfirst($session->status) }}</td>
                            <td class="table-cell">{{ $session->expires_at?->diffForHumans() ?? 'Not started' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-8 text-center text-sm text-slate-500" colspan="4">No Wi-Fi sessions recorded on this router yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection

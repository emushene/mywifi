@extends('layouts.admin')

@section('title', 'Routers')
@section('heading', 'MikroTik routers')
@section('description', 'Onboard routers behind CGNAT with one command, or manage existing devices across your locations.')

@section('actions')
    <a class="button-primary w-full sm:w-auto" href="{{ route('admin.routers.create') }}">Register router (WireGuard VPN)</a>
@endsection

@section('content')
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-2">
            <p class="text-xs font-bold uppercase tracking-wider text-brand-700">Zero-Touch Onboarding (Recommended for CGNAT)</p>
            <h2 class="text-lg font-bold text-brand-950">Add a MikroTik router in one command</h2>
            <p class="text-sm text-slate-600">No public IP, port forwarding, or manual user setup required. Pick a location, generate a one-line command, and paste it into WinBox Terminal.</p>
        </div>

        <form class="mt-4 grid gap-4 sm:grid-cols-3 sm:items-end" method="POST" action="{{ route('admin.routers.quick-onboard') }}">
            @csrf
            <div>
                <label class="form-label" for="quick_location_id">Service location <span class="text-brand-700">*</span></label>
                <select class="form-control" id="quick_location_id" name="location_id" required>
                    <option value="">Select a location</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}">{{ $location->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="form-label" for="quick_router_name">Router name (optional)</label>
                <input class="form-control" id="quick_router_name" type="text" name="router_name" placeholder="Defaults to router identity">
            </div>
            <div>
                <button class="button-primary w-full" type="submit">Generate 1-line command</button>
            </div>
        </form>

        @if(session('quick_onboard_command'))
            <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm font-semibold text-emerald-950">Paste this into MikroTik WinBox → New Terminal (valid for 2 hours):</p>
                    <button
                        class="button-secondary shrink-0"
                        type="button"
                        onclick="navigator.clipboard.writeText(document.getElementById('quickOnboardCmd').value).then(() => { this.textContent = 'Copied!'; setTimeout(() => { this.textContent = 'Copy command'; }, 2000); })"
                    >
                        Copy command
                    </button>
                </div>
                <textarea
                    id="quickOnboardCmd"
                    class="mt-3 w-full rounded-xl border border-emerald-300 bg-slate-950 p-3 font-mono text-xs leading-6 text-slate-100 focus:outline-none"
                    rows="2"
                    readonly
                >{{ session('quick_onboard_command') }}</textarea>
                <p class="mt-2 text-xs text-emerald-900">After running it, refresh this page — your router will appear automatically below and sync every 10 seconds.</p>
            </div>
        @endif
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-1 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <h2 class="font-semibold text-brand-950">Network equipment</h2>
            <p class="text-sm text-slate-500">{{ $routers->total() }} {{ \Illuminate\Support\Str::plural('router', $routers->total()) }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] divide-y divide-slate-200">
                <thead>
                    <tr>
                        <th class="table-heading">Router</th>
                        <th class="table-heading">Location</th>
                        <th class="table-heading">Tunnel / Endpoint</th>
                        <th class="table-heading">VPN status</th>
                        <th class="table-heading">Onboarding</th>
                        <th class="table-heading">Status</th>
                        <th class="table-heading">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($routers as $router)
                        @php
                            $onboardingBadge = match ($router->onboarding_status) {
                                'onboarded' => 'bg-emerald-100 text-emerald-900',
                                'connected' => 'bg-amber-100 text-amber-900',
                                default => 'bg-slate-100 text-slate-600',
                            };
                            $onboardingLabel = match ($router->onboarding_status) {
                                'onboarded' => 'Onboarded',
                                'connected' => 'Connected',
                                default => 'Pending',
                            };
                            $vpnBadge = match ($router->vpn_status) {
                                'connected' => 'bg-emerald-100 text-emerald-900',
                                'disconnected' => 'bg-red-100 text-red-800',
                                default => 'bg-slate-100 text-slate-600',
                            };
                            $vpnLabel = match ($router->vpn_status) {
                                'connected' => 'Connected',
                                'disconnected' => 'Disconnected',
                                default => 'Pending',
                            };
                        @endphp
                        <tr class="transition hover:bg-slate-50">
                            <td class="table-cell font-semibold text-brand-950">
                                <a class="underline-offset-4 hover:underline" href="{{ route('admin.routers.show', $router) }}">{{ $router->name }}</a>
                            </td>
                            <td class="table-cell">{{ $router->location->name }}</td>
                            <td class="table-cell">
                                @if($router->isPullMode())
                                    <span class="inline-flex rounded-full bg-brand-100 px-2.5 py-0.5 text-xs font-semibold text-brand-900">CGNAT Pull Mode</span>
                                @else
                                    {{ $router->host }}:{{ $router->api_port }}
                                @endif
                            </td>
                            <td class="table-cell">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $vpnBadge }}">
                                    {{ $vpnLabel }}
                                </span>
                            </td>
                            <td class="table-cell">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $onboardingBadge }}">
                                    {{ $onboardingLabel }}
                                </span>
                            </td>
                            <td class="table-cell">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $router->is_active ? 'bg-brand-100 text-brand-900' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $router->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="table-cell">
                                <div class="flex items-center gap-3">
                                    <a class="font-semibold text-brand-800 underline-offset-4 hover:underline" href="{{ route('admin.routers.show', $router) }}">Details</a>
                                    <a class="font-semibold text-brand-800 underline-offset-4 hover:underline" href="{{ route('admin.routers.edit', $router) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.routers.destroy', $router) }}" onsubmit="return confirm('Delete this router?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="font-semibold text-slate-600 underline-offset-4 hover:text-red-700 hover:underline" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-12 text-center text-sm text-slate-500" colspan="7">No routers registered yet. Use the 1-line command generator above to onboard your first router.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($routers->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $routers->links() }}</div>
        @endif
    </section>
@endsection

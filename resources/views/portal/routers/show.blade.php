@extends('layouts.portal')

@section('title', $router->name ?: 'Router details')

@section('content')
    <a class="text-sm font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.routers.index') }}">← Routers</a>
    <div class="mt-3 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-brand-950">{{ $router->name ?: $router->identity ?: 'MikroTik router' }}</h1>
            <p class="mt-2 text-sm text-slate-600">{{ $router->location->name }}{{ $router->location->city ? ' · '.$router->location->city : '' }}</p>
        </div>
        <span class="rounded-full px-3 py-1 text-xs font-bold {{ $router->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ $router->is_active ? 'Connected' : 'Needs attention' }}</span>
    </div>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <h2 class="font-bold text-brand-950">Router status</h2>
        <dl class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            <div><dt class="text-sm text-slate-500">Connection mode</dt><dd class="mt-1 font-semibold text-slate-900">{{ ucfirst($router->connection_mode ?: 'direct') }}</dd></div>
            <div><dt class="text-sm text-slate-500">Router model</dt><dd class="mt-1 font-semibold text-slate-900">{{ $router->model ?: 'Not reported' }}</dd></div>
            <div><dt class="text-sm text-slate-500">RouterOS version</dt><dd class="mt-1 font-semibold text-slate-900">{{ $router->routeros_version ?: 'Not reported' }}</dd></div>
            <div><dt class="text-sm text-slate-500">Active Wi-Fi sessions</dt><dd class="mt-1 font-semibold text-slate-900">{{ $activeSessions }}</dd></div>
            <div><dt class="text-sm text-slate-500">Last connected</dt><dd class="mt-1 font-semibold text-slate-900">{{ $router->last_connected_at?->format('d M Y, H:i') ?: 'Not connected yet' }}</dd></div>
            <div><dt class="text-sm text-slate-500">Onboarding</dt><dd class="mt-1 font-semibold text-slate-900">{{ ucfirst($router->onboarding_status ?: 'pending') }}</dd></div>
        </dl>
        @if($router->last_connection_error)
            <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-6 text-amber-950">
                <p class="font-semibold">The latest router connection attempt needs attention.</p>
                <p class="mt-1">Contact your organization owner or SwordTech support for troubleshooting details.</p>
            </div>
        @endif
        <p class="mt-6 border-t border-slate-100 pt-4 text-xs leading-5 text-slate-500">Sensitive router credentials are intentionally not displayed here. Contact your organization owner if access needs to be changed.</p>
    </section>
@endsection

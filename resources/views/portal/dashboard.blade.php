@extends('layouts.portal')

@section('title', 'Overview')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-sm font-semibold text-brand-700">{{ $organization->name }}</p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-brand-950">Network overview</h1>
            <p class="mt-2 text-sm text-slate-600">Manage your locations and see how your Wi-Fi network is performing.</p>
        </div>
        @if(auth()->user()->hasOrganizationRole('owner', 'manager'))
            <a class="button-primary" href="{{ route('portal.routers.create') }}">Add a router</a>
        @endif
    </div>

    <section class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-4" aria-label="Organization totals">
        @foreach([
            ['label' => 'Locations', 'value' => $locations->count()],
            ['label' => 'Routers', 'value' => $locations->sum('routers_count')],
            ['label' => 'Wi-Fi packages', 'value' => $locations->sum('packages_count')],
            ['label' => 'Active sessions', 'value' => $activeSessions],
        ] as $metric)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-500">{{ $metric['label'] }}</p>
                <p class="mt-2 text-3xl font-extrabold tracking-tight text-brand-950">{{ $metric['value'] }}</p>
            </article>
        @endforeach
    </section>

    <div class="mt-8 grid gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="font-bold text-brand-950">Your locations</h2>
                    <p class="mt-1 text-sm text-slate-500">Each location has its own routers and access packages.</p>
                </div>
                <a class="text-sm font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.locations.index') }}">All locations</a>
            </div>
            @forelse($locations as $location)
                <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 last:border-b-0">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900">{{ $location->name }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $location->city ?: 'City not set' }} · {{ $location->routers_count }} routers · {{ $location->packages_count }} packages</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $location->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $location->is_active ? 'Active' : 'Inactive' }}</span>
                </div>
            @empty
                <p class="px-5 py-8 text-sm text-slate-500">No locations yet.</p>
            @endforelse
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="flex items-center justify-between gap-4 border-b border-slate-200 px-5 py-4">
                <div>
                    <h2 class="font-bold text-brand-950">Recent routers</h2>
                    <p class="mt-1 text-sm text-slate-500">Router health and connection status.</p>
                </div>
                <a class="text-sm font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.routers.index') }}">All routers</a>
            </div>
            @forelse($routers as $router)
                <a class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 last:border-b-0 hover:bg-slate-50" href="{{ route('portal.routers.show', $router->id) }}">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900">{{ $router->name ?: $router->identity ?: 'MikroTik router' }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $router->location->name }}</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $router->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ $router->is_active ? 'Online' : 'Needs attention' }}</span>
                </a>
            @empty
                <p class="px-5 py-8 text-sm text-slate-500">No routers have been added to your locations.</p>
            @endforelse
        </section>
    </div>

    @if(auth()->user()->hasOrganizationRole('owner', 'manager'))
        <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-200 px-5 py-4">
                <h2 class="font-bold text-brand-950">Recent payments</h2>
                <p class="mt-1 text-sm text-slate-500">Payment activity across your organization.</p>
            </div>
            @forelse($recentPayments as $payment)
                <div class="grid gap-1 border-b border-slate-100 px-5 py-4 last:border-b-0 sm:grid-cols-4 sm:items-center">
                    <span class="font-semibold text-slate-900">{{ $payment->package?->name ?: 'Wi-Fi access' }}</span>
                    <span class="text-sm text-slate-500">{{ $payment->location->name }}</span>
                    <span class="text-sm text-slate-600">KSh {{ number_format((float) $payment->amount, 2) }}</span>
                    <span class="text-sm text-slate-500">{{ $payment->created_at->format('d M Y, H:i') }}</span>
                </div>
            @empty
                <p class="px-5 py-8 text-sm text-slate-500">No payment activity yet.</p>
            @endforelse
        </section>
    @endif
@endsection

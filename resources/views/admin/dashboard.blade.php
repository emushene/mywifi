@extends('layouts.admin')

@section('title', 'Dashboard')
@section('heading', 'Operations overview')
@section('description', 'A clear view of your SwordTech Wi-Fi infrastructure and service setup.')

@section('content')
    <section aria-label="Infrastructure summary" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Locations</p>
            <p class="mt-4 text-3xl font-bold tracking-tight text-brand-950">{{ $stats['locations'] }}</p>
            <p class="mt-1 text-sm text-slate-500">Service locations</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Routers</p>
            <p class="mt-4 text-3xl font-bold tracking-tight text-brand-950">{{ $stats['routers'] }}</p>
            <p class="mt-1 text-sm text-slate-500">{{ $stats['online_routers'] }} online · {{ $stats['active_routers'] }} active</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Revenue today</p>
            <p class="mt-4 text-3xl font-bold tracking-tight text-brand-950">KSh {{ number_format($stats['revenue_today'], 0) }}</p>
            <p class="mt-1 text-sm text-slate-500">Total KSh {{ number_format($stats['revenue_total'], 0) }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Customers & sessions</p>
            <p class="mt-4 text-3xl font-bold tracking-tight text-brand-950">{{ $stats['active_sessions'] }}</p>
            <p class="mt-1 text-sm text-slate-500">Active sessions · {{ $stats['customers'] }} paid customers</p>
        </article>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <div class="mb-5">
            <h2 class="text-lg font-bold text-brand-950">Manage your network</h2>
            <p class="mt-1 text-sm text-slate-600">Set up locations, MikroTik equipment, and customer plans.</p>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            <a class="group rounded-xl border border-slate-200 p-4 transition hover:border-brand-700 hover:bg-brand-50" href="{{ route('admin.locations.index') }}">
                <span class="block font-semibold text-brand-950">Wi-Fi locations</span>
                <span class="mt-1 block text-sm text-slate-600">Manage service areas and contact details.</span>
                <span class="mt-4 block text-sm font-semibold text-brand-800 group-hover:text-brand-950">Manage locations <span aria-hidden="true">→</span></span>
            </a>
            <a class="group rounded-xl border border-slate-200 p-4 transition hover:border-brand-700 hover:bg-brand-50" href="{{ route('admin.routers.index') }}">
                <span class="block font-semibold text-brand-950">MikroTik routers</span>
                <span class="mt-1 block text-sm text-slate-600">Organize network devices by location.</span>
                <span class="mt-4 block text-sm font-semibold text-brand-800 group-hover:text-brand-950">Manage routers <span aria-hidden="true">→</span></span>
            </a>
            <a class="group rounded-xl border border-slate-200 p-4 transition hover:border-brand-700 hover:bg-brand-50" href="{{ route('admin.packages.index') }}">
                <span class="block font-semibold text-brand-950">Wi-Fi packages</span>
                <span class="mt-1 block text-sm text-slate-600">Configure pricing, access duration, and speed.</span>
                <span class="mt-4 block text-sm font-semibold text-brand-800 group-hover:text-brand-950">Manage packages <span aria-hidden="true">→</span></span>
            </a>
        </div>
    </section>
@endsection

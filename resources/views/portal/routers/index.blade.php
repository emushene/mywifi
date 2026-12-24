@extends('layouts.portal')

@section('title', 'Routers')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-brand-950">Routers</h1>
            <p class="mt-2 text-sm text-slate-600">See your MikroTik devices and connect a router to one of your locations.</p>
        </div>
        @if(auth()->user()->hasOrganizationRole('owner', 'manager'))
            <a class="button-primary" href="{{ route('portal.routers.create') }}">Connect a router</a>
        @endif
    </div>

    @if(session('quick_onboard_command'))
        <section class="mt-6 rounded-2xl border border-sky-200 bg-sky-50 p-5" role="status">
            <h2 class="font-bold text-sky-950">Temporary router setup command</h2>
            <p class="mt-2 text-sm leading-6 text-sky-900">Run this command in the MikroTik terminal within two hours. Treat it as a private setup link; it expires automatically.</p>
            <code class="mt-4 block overflow-x-auto rounded-xl bg-slate-950 p-4 text-sm text-emerald-200">{{ session('quick_onboard_command') }}</code>
        </section>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        @forelse($routers as $router)
            <a class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-100 hover:shadow-md" href="{{ route('portal.routers.show', $router->id) }}">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0">
                        <p class="truncate text-lg font-bold text-brand-950">{{ $router->name ?: $router->identity ?: 'MikroTik router' }}</p>
                        <p class="mt-1 text-sm text-slate-500">{{ $router->location->name }}</p>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-bold {{ $router->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800' }}">{{ $router->is_active ? 'Online' : 'Offline' }}</span>
                </div>
                <dl class="mt-5 grid grid-cols-2 gap-3 text-sm">
                    <div><dt class="text-slate-500">Mode</dt><dd class="mt-1 font-semibold text-slate-800">{{ ucfirst($router->connection_mode ?: 'direct') }}</dd></div>
                    <div><dt class="text-slate-500">Last connected</dt><dd class="mt-1 font-semibold text-slate-800">{{ $router->last_connected_at?->diffForHumans() ?: 'Not connected yet' }}</dd></div>
                </dl>
            </a>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 sm:col-span-2">
                <h2 class="font-bold text-brand-950">No routers connected yet</h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">Choose a location, generate a temporary onboarding command and run it in the MikroTik terminal. Router passwords remain private and are never shown in this portal.</p>
                @if(auth()->user()->hasOrganizationRole('owner', 'manager'))
                    <a class="button-primary mt-5" href="{{ route('portal.routers.create') }}">Connect your first router</a>
                @endif
            </div>
        @endforelse
    </div>
    <div class="mt-6">{{ $routers->links() }}</div>
@endsection

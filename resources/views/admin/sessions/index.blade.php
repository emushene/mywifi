@extends('layouts.admin')

@section('title', 'Sessions')
@section('heading', 'Customer Wi-Fi sessions')
@section('description', 'Monitor provisioned and active hotspot sessions across all routers and disconnect customers when needed.')

@section('content')
    <section aria-label="Session summary" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Active online</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-emerald-800">{{ $summary['active_count'] }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Provisioned (awaiting login)</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-brand-950">{{ $summary['provisioned_count'] }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Expired</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-700">{{ $summary['expired_count'] }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Failed</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-red-700">{{ $summary['failed_count'] }}</p>
        </article>
    </section>

    @if(($summary['stale_expiring_count'] ?? 0) > 0)
        <div class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <strong>{{ $summary['stale_expiring_count'] }}</strong> pull-mode {{ Str::plural('session', $summary['stale_expiring_count']) }} {{ $summary['stale_expiring_count'] === 1 ? 'has' : 'have' }} been waiting in <strong>Expiring</strong> for more than 2 minutes. Check that the router is online and polling sync.
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-4 sm:px-6 lg:flex-row lg:items-center lg:justify-between">
            <h2 class="font-semibold text-brand-950">All sessions</h2>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <form class="flex gap-2" method="GET" action="{{ route('admin.sessions.index') }}">
                    @if($status)
                        <input type="hidden" name="status" value="{{ $status }}">
                    @endif
                    <input
                        class="min-h-9 rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs text-slate-900 placeholder:text-slate-400 focus:border-brand-700 focus:outline-none"
                        type="search"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="Phone, MAC, user, receipt..."
                    >
                    <button class="rounded-xl bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-200" type="submit">Search</button>
                </form>
                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                    <a class="rounded-full px-3 py-1.5 {{ ! $status ? 'bg-brand-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}" href="{{ route('admin.sessions.index', array_filter(['q' => $search ?? null])) }}">All</a>
                    <a class="rounded-full px-3 py-1.5 {{ $status === 'active' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}" href="{{ route('admin.sessions.index', array_filter(['status' => 'active', 'q' => $search ?? null])) }}">Active</a>
                    <a class="rounded-full px-3 py-1.5 {{ $status === 'provisioned' ? 'bg-brand-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}" href="{{ route('admin.sessions.index', array_filter(['status' => 'provisioned', 'q' => $search ?? null])) }}">Provisioned</a>
                    <a class="rounded-full px-3 py-1.5 {{ $status === 'expired' ? 'bg-slate-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}" href="{{ route('admin.sessions.index', array_filter(['status' => 'expired', 'q' => $search ?? null])) }}">Expired</a>
                    <a class="rounded-full px-3 py-1.5 {{ $status === 'failed' ? 'bg-red-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}" href="{{ route('admin.sessions.index', array_filter(['status' => 'failed', 'q' => $search ?? null])) }}">Failed</a>
                </div>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[950px] divide-y divide-slate-200">
                <thead>
                    <tr>
                        <th class="table-heading">Customer</th>
                        <th class="table-heading">HotSpot user</th>
                        <th class="table-heading">Router</th>
                        <th class="table-heading">Package</th>
                        <th class="table-heading">Status</th>
                        <th class="table-heading">Expires</th>
                        <th class="table-heading">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sessions as $session)
                        @php
                            $badge = match ($session->status) {
                                'active' => 'bg-emerald-100 text-emerald-900',
                                'provisioned' => 'bg-brand-100 text-brand-900',
                                'expiring', 'provisioning' => 'bg-amber-100 text-amber-900',
                                'failed' => 'bg-red-100 text-red-800',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <tr class="transition hover:bg-slate-50">
                            <td class="table-cell font-mono text-xs font-semibold text-brand-950">{{ $session->phone_number }}</td>
                            <td class="table-cell font-mono text-xs">
                                @if($session->hotspot_username)
                                    <div class="flex items-center gap-2">
                                        <span>{{ $session->hotspot_username }}</span>
                                        <button class="rounded bg-slate-100 px-1.5 py-0.5 text-[10px] font-sans font-semibold text-slate-600 hover:bg-slate-200" type="button" data-copy-text="{{ $session->hotspot_username }}">Copy</button>
                                    </div>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="table-cell">{{ $session->router?->name ?? '—' }}</td>
                            <td class="table-cell">{{ $session->package?->name ?? '—' }}</td>
                            <td class="table-cell">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">{{ ucfirst($session->status) }}</span>
                            </td>
                            <td class="table-cell text-xs text-slate-500">{{ $session->expires_at?->diffForHumans() ?? 'Not started' }}</td>
                            <td class="table-cell">
                                @if(in_array($session->status, ['active', 'provisioned'], true))
                                    <div class="flex flex-wrap items-center gap-3">
                                        @if($session->device_mac)
                                            <form method="POST" action="{{ route('admin.sessions.reset-mac', $session) }}">
                                                @csrf
                                                <button class="text-xs font-semibold text-brand-700 underline-offset-4 hover:underline" type="button" data-inline-confirm>Reset MAC</button>
                                                <span class="hidden inline-flex items-center gap-2" data-confirm-box>
                                                    <button class="rounded bg-brand-900 px-2 py-1 text-[11px] font-semibold text-white hover:bg-brand-800" type="submit">Confirm</button>
                                                    <button class="text-[11px] font-semibold text-slate-500 hover:text-slate-700" type="button" data-confirm-cancel>Cancel</button>
                                                </span>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.sessions.disconnect', $session) }}">
                                            @csrf
                                            <button class="text-xs font-semibold text-red-700 underline-offset-4 hover:underline" type="button" data-inline-confirm>Disconnect</button>
                                            <span class="hidden inline-flex items-center gap-2" data-confirm-box>
                                                <button class="rounded bg-red-700 px-2 py-1 text-[11px] font-semibold text-white hover:bg-red-800" type="submit">Confirm</button>
                                                <button class="text-[11px] font-semibold text-slate-500 hover:text-slate-700" type="button" data-confirm-cancel>Cancel</button>
                                            </span>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-12 text-center text-sm text-slate-500" colspan="7">No Wi-Fi sessions recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($sessions->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $sessions->links() }}</div>
        @endif
    </section>

    @if($sessions->contains(fn ($s) => in_array($s->status, ['provisioning', 'expiring'], true)))
        <script>
            setTimeout(function () {
                if (!document.hidden && !document.querySelector('[data-confirm-box]:not(.hidden)')) {
                    window.location.reload();
                }
            }, 15000);
        </script>
    @endif
@endsection

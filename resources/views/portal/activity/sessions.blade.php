@extends('layouts.portal')

@section('title', 'Wi-Fi sessions')

@section('content')
    <h1 class="text-3xl font-extrabold tracking-tight text-brand-950">Wi-Fi sessions</h1>
    <p class="mt-2 text-sm text-slate-600">Customer access activity across your organization. Credentials are not displayed.</p>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[52rem]">
                <thead><tr><th class="table-heading">Customer</th><th class="table-heading">Location</th><th class="table-heading">Package</th><th class="table-heading">Router</th><th class="table-heading">Status</th><th class="table-heading">Started</th><th class="table-heading">Expires</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($sessions as $session)
                        <tr>
                            <td class="table-cell">{{ $session->phone_number ?: 'Customer' }}</td>
                            <td class="table-cell">{{ $session->payment->location->name }}</td>
                            <td class="table-cell">{{ $session->package?->name ?: '—' }}</td>
                            <td class="table-cell">{{ $session->router?->name ?: $session->router?->identity ?: '—' }}</td>
                            <td class="table-cell"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ ucfirst($session->status) }}</span></td>
                            <td class="table-cell">{{ $session->started_at?->format('d M Y, H:i') ?: '—' }}</td>
                            <td class="table-cell">{{ $session->expires_at?->format('d M Y, H:i') ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td class="table-cell py-10 text-center text-slate-500" colspan="7">No Wi-Fi sessions recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $sessions->links() }}</div>
    </div>
@endsection

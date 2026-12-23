@extends('layouts.admin')

@section('title', 'Payments')
@section('heading', 'Payments & revenue')
@section('description', 'Track M-Pesa STK Push transactions, receipts, and customer purchases across all locations.')

@section('content')
    <section aria-label="Payment summary" class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Revenue today</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-brand-950">KSh {{ number_format($summary['revenue_today'], 0) }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Total revenue</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-brand-950">KSh {{ number_format($summary['revenue_total'], 0) }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Paid transactions</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-emerald-800">{{ $summary['paid_count'] }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <p class="text-sm font-semibold text-slate-600">Pending payments</p>
            <p class="mt-3 text-3xl font-bold tracking-tight text-amber-700">{{ $summary['pending_count'] }}</p>
        </article>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <h2 class="font-semibold text-brand-950">Recent transactions</h2>
            <div class="flex flex-wrap gap-2 text-xs font-semibold">
                <a class="rounded-full px-3 py-1.5 {{ ! $status ? 'bg-brand-900 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}" href="{{ route('admin.payments.index') }}">All</a>
                <a class="rounded-full px-3 py-1.5 {{ $status === 'paid' ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}" href="{{ route('admin.payments.index', ['status' => 'paid']) }}">Paid</a>
                <a class="rounded-full px-3 py-1.5 {{ $status === 'pending' ? 'bg-amber-600 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}" href="{{ route('admin.payments.index', ['status' => 'pending']) }}">Pending</a>
                <a class="rounded-full px-3 py-1.5 {{ $status === 'failed' ? 'bg-red-700 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}" href="{{ route('admin.payments.index', ['status' => 'failed']) }}">Failed</a>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] divide-y divide-slate-200">
                <thead>
                    <tr>
                        <th class="table-heading">Phone</th>
                        <th class="table-heading">Package</th>
                        <th class="table-heading">Location</th>
                        <th class="table-heading">Amount</th>
                        <th class="table-heading">M-Pesa receipt</th>
                        <th class="table-heading">Status</th>
                        <th class="table-heading">Session</th>
                        <th class="table-heading">Date</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $payment)
                        @php
                            $badge = match ($payment->status) {
                                'paid' => 'bg-emerald-100 text-emerald-900',
                                'pending' => 'bg-amber-100 text-amber-900',
                                default => 'bg-red-100 text-red-800',
                            };
                        @endphp
                        <tr class="transition hover:bg-slate-50">
                            <td class="table-cell font-mono text-xs font-semibold text-brand-950">{{ $payment->phone_number }}</td>
                            <td class="table-cell">{{ $payment->package?->name ?? '—' }}</td>
                            <td class="table-cell">{{ $payment->location?->name ?? '—' }}</td>
                            <td class="table-cell font-semibold">KSh {{ number_format((float) $payment->amount, 0) }}</td>
                            <td class="table-cell font-mono text-xs">{{ $payment->mpesa_receipt_number ?? '—' }}</td>
                            <td class="table-cell">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $badge }}">{{ ucfirst($payment->status) }}</span>
                            </td>
                            <td class="table-cell text-xs">{{ $payment->wifiSession?->status ? ucfirst($payment->wifiSession->status) : '—' }}</td>
                            <td class="table-cell text-xs text-slate-500">{{ ($payment->paid_at ?? $payment->created_at)->diffForHumans() }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-12 text-center text-sm text-slate-500" colspan="8">No payments found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($payments->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $payments->links() }}</div>
        @endif
    </section>
@endsection

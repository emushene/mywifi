@extends('layouts.portal')

@section('title', 'Payments')

@section('content')
    <h1 class="text-3xl font-extrabold tracking-tight text-brand-950">Payments</h1>
    <p class="mt-2 text-sm text-slate-600">Payment records for your organization’s locations.</p>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[48rem]">
                <thead><tr><th class="table-heading">Date</th><th class="table-heading">Phone</th><th class="table-heading">Location</th><th class="table-heading">Package</th><th class="table-heading">Amount</th><th class="table-heading">Status</th><th class="table-heading">Provider</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $payment)
                        <tr>
                            <td class="table-cell">{{ $payment->paid_at?->format('d M Y, H:i') ?: $payment->created_at->format('d M Y, H:i') }}</td>
                            <td class="table-cell">{{ $payment->phone_number }}</td>
                            <td class="table-cell">{{ $payment->location->name }}</td>
                            <td class="table-cell">{{ $payment->package?->name ?: '—' }}</td>
                            <td class="table-cell">KSh {{ number_format((float) $payment->amount, 2) }}</td>
                            <td class="table-cell"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-700">{{ ucfirst($payment->status) }}</span></td>
                            <td class="table-cell">{{ $payment->provider ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td class="table-cell py-10 text-center text-slate-500" colspan="7">No payment records found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $payments->links() }}</div>
    </div>
@endsection

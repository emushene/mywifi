@extends('layouts.portal')

@section('title', 'Wi-Fi packages')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-brand-950">Wi-Fi packages</h1>
            <p class="mt-2 text-sm text-slate-600">Packages define the price, access duration and speed for hotspot customers.</p>
        </div>
        @if(auth()->user()->hasOrganizationRole('owner', 'manager'))
            <a class="button-primary" href="{{ route('portal.packages.create') }}">Create package</a>
        @endif
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[52rem]">
                <thead><tr><th class="table-heading">Package</th><th class="table-heading">Location</th><th class="table-heading">Price</th><th class="table-heading">Validity</th><th class="table-heading">Speed (down/up)</th><th class="table-heading">Status</th>@if(auth()->user()->hasOrganizationRole('owner', 'manager'))<th class="table-heading">Manage</th>@endif</tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($packages as $package)
                        <tr>
                            <td class="table-cell font-semibold text-slate-900">{{ $package->name }}@if($package->description)<span class="mt-1 block max-w-xs truncate text-xs font-normal text-slate-500">{{ $package->description }}</span>@endif</td>
                            <td class="table-cell">{{ $package->location->name }}</td>
                            <td class="table-cell">KSh {{ number_format((float) $package->price, 2) }}</td>
                            <td class="table-cell">{{ $package->formattedValidity() }}</td>
                            <td class="table-cell">{{ $package->download_speed }}/{{ $package->upload_speed }} Mbps</td>
                            <td class="table-cell"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $package->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $package->is_active ? 'Active' : 'Inactive' }}</span></td>
                            @if(auth()->user()->hasOrganizationRole('owner', 'manager'))<td class="table-cell"><a class="font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.packages.edit', $package->id) }}">Edit</a></td>@endif
                        </tr>
                    @empty
                        <tr><td class="table-cell py-10 text-center text-slate-500" colspan="7">No Wi-Fi packages have been created for your locations.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $packages->links() }}</div>
    </div>
@endsection

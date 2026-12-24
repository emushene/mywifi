@extends('layouts.portal')

@section('title', 'Locations')

@section('content')
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight text-brand-950">Locations</h1>
            <p class="mt-2 text-sm text-slate-600">Organize routers and Wi-Fi packages by the places you serve.</p>
        </div>
        @if(auth()->user()->hasOrganizationRole('owner', 'manager'))
            <a class="button-primary" href="{{ route('portal.locations.create') }}">Add location</a>
        @endif
    </div>

    <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[42rem]">
                <thead>
                    <tr>
                        <th class="table-heading">Location</th>
                        <th class="table-heading">City</th>
                        <th class="table-heading">Routers</th>
                        <th class="table-heading">Packages</th>
                        <th class="table-heading">Status</th>
                        @if(auth()->user()->hasOrganizationRole('owner', 'manager'))<th class="table-heading">Manage</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($locations as $location)
                        <tr>
                            <td class="table-cell font-semibold text-slate-900">{{ $location->name }}</td>
                            <td class="table-cell">{{ $location->city ?: '—' }}</td>
                            <td class="table-cell">{{ $location->routers_count }}</td>
                            <td class="table-cell">{{ $location->packages_count }}</td>
                            <td class="table-cell"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $location->is_active ? 'bg-emerald-50 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">{{ $location->is_active ? 'Active' : 'Inactive' }}</span></td>
                            @if(auth()->user()->hasOrganizationRole('owner', 'manager'))
                                <td class="table-cell"><a class="font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.locations.edit', $location->id) }}">Edit</a></td>
                            @endif
                        </tr>
                    @empty
                        <tr><td class="table-cell py-10 text-center text-slate-500" colspan="6">Create your first location to start organizing your network.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3">{{ $locations->links() }}</div>
    </div>
@endsection

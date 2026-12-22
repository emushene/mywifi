@extends('layouts.admin')

@section('title', 'Locations')
@section('heading', 'Wi-Fi locations')
@section('description', 'Manage the service locations and contact details for your network.')

@section('actions')
    <a class="button-primary w-full sm:w-auto" href="{{ route('admin.locations.create') }}">Add location</a>
@endsection

@section('content')
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-1 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <h2 class="font-semibold text-brand-950">Location directory</h2>
            <p class="text-sm text-slate-500">{{ $locations->total() }} {{ \Illuminate\Support\Str::plural('location', $locations->total()) }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] divide-y divide-slate-200">
                <thead>
                    <tr>
                        <th class="table-heading">Location</th>
                        <th class="table-heading">Code</th>
                        <th class="table-heading">City</th>
                        <th class="table-heading">Contact</th>
                        <th class="table-heading">Status</th>
                        <th class="table-heading"><span class="sr-only">Actions</span>Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($locations as $location)
                        <tr class="transition hover:bg-slate-50">
                            <td class="table-cell font-semibold text-brand-950">{{ $location->name }}</td>
                            <td class="table-cell">{{ $location->code }}</td>
                            <td class="table-cell">{{ $location->city ?? '—' }}</td>
                            <td class="table-cell">{{ $location->contact_phone ?? '—' }}</td>
                            <td class="table-cell">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $location->is_active ? 'bg-brand-100 text-brand-900' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $location->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="table-cell">
                                <div class="flex items-center gap-3">
                                    <a class="font-semibold text-brand-800 underline-offset-4 hover:underline" href="{{ route('admin.locations.edit', $location) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.locations.destroy', $location) }}" onsubmit="return confirm('Delete this location?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="font-semibold text-slate-600 underline-offset-4 hover:text-red-700 hover:underline" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-12 text-center text-sm text-slate-500" colspan="6">No locations yet. Add a location to start organizing your network.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($locations->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $locations->links() }}</div>
        @endif
    </section>
@endsection

@extends('layouts.admin')

@section('title', 'Wi-Fi packages')
@section('heading', 'Wi-Fi packages')
@section('description', 'Set up customer plans with clear pricing, access duration, and connection speeds.')

@section('actions')
    <a class="button-primary w-full sm:w-auto" href="{{ route('admin.packages.create') }}">Add package</a>
@endsection

@section('content')
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-1 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <h2 class="font-semibold text-brand-950">Package catalogue</h2>
            <p class="text-sm text-slate-500">{{ $packages->total() }} {{ \Illuminate\Support\Str::plural('package', $packages->total()) }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] divide-y divide-slate-200">
                <thead>
                    <tr>
                        <th class="table-heading">Package</th>
                        <th class="table-heading">Location</th>
                        <th class="table-heading">Price</th>
                        <th class="table-heading">Validity</th>
                        <th class="table-heading">Speed (down/up)</th>
                        <th class="table-heading">Status</th>
                        <th class="table-heading">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($packages as $package)
                        <tr class="transition hover:bg-slate-50">
                            <td class="table-cell font-semibold text-brand-950">{{ $package->name }}</td>
                            <td class="table-cell">{{ $package->location->name }}</td>
                            <td class="table-cell font-semibold text-brand-950">KSh {{ number_format((float) $package->price, 2) }}</td>
                            <td class="table-cell">
                                @if($package->validity_minutes >= 1440)
                                    {{ number_format($package->validity_minutes / 1440, 1) }} days
                                @elseif($package->validity_minutes >= 60)
                                    {{ number_format($package->validity_minutes / 60, 1) }} hours
                                @else
                                    {{ $package->validity_minutes }} minutes
                                @endif
                            </td>
                            <td class="table-cell">{{ $package->download_speed }} / {{ $package->upload_speed }} Mbps</td>
                            <td class="table-cell">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $package->is_active ? 'bg-brand-100 text-brand-900' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $package->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="table-cell">
                                <div class="flex items-center gap-3">
                                    <a class="font-semibold text-brand-800 underline-offset-4 hover:underline" href="{{ route('admin.packages.edit', $package) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.packages.destroy', $package) }}" onsubmit="return confirm('Delete this package?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="font-semibold text-slate-600 underline-offset-4 hover:text-red-700 hover:underline" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-12 text-center text-sm text-slate-500" colspan="7">No packages yet. Add a package to make it available to customers.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($packages->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $packages->links() }}</div>
        @endif
    </section>
@endsection

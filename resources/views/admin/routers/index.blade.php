@extends('layouts.admin')

@section('title', 'Routers')
@section('heading', 'MikroTik routers')
@section('description', 'Manage network equipment and verify device connections across your locations.')

@section('actions')
    <a class="button-primary w-full sm:w-auto" href="{{ route('admin.routers.create') }}">Add router</a>
@endsection

@section('content')
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-1 border-b border-slate-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <h2 class="font-semibold text-brand-950">Network equipment</h2>
            <p class="text-sm text-slate-500">{{ $routers->total() }} {{ \Illuminate\Support\Str::plural('router', $routers->total()) }}</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] divide-y divide-slate-200">
                <thead>
                    <tr>
                        <th class="table-heading">Router</th>
                        <th class="table-heading">Location</th>
                        <th class="table-heading">Management address</th>
                        <th class="table-heading">API port</th>
                        <th class="table-heading">Status</th>
                        <th class="table-heading">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($routers as $router)
                        <tr class="transition hover:bg-slate-50">
                            <td class="table-cell font-semibold text-brand-950">{{ $router->name }}</td>
                            <td class="table-cell">{{ $router->location->name }}</td>
                            <td class="table-cell">{{ $router->host }}</td>
                            <td class="table-cell">{{ $router->api_port }}</td>
                            <td class="table-cell">
                                <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $router->is_active ? 'bg-brand-100 text-brand-900' : 'bg-slate-100 text-slate-600' }}">
                                    {{ $router->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="table-cell">
                                <div class="flex items-center gap-3">
                                    <a class="font-semibold text-brand-800 underline-offset-4 hover:underline" href="{{ route('admin.routers.edit', $router) }}">Edit</a>
                                    <form method="POST" action="{{ route('admin.routers.test-connection', $router) }}">
                                        @csrf
                                        <button class="font-semibold text-brand-800 underline-offset-4 hover:underline" type="submit">Test connection</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.routers.destroy', $router) }}" onsubmit="return confirm('Delete this router?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="font-semibold text-slate-600 underline-offset-4 hover:text-red-700 hover:underline" type="submit">Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td class="px-4 py-12 text-center text-sm text-slate-500" colspan="6">No routers registered yet. Add a router to connect it to a location.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($routers->hasPages())
            <div class="border-t border-slate-200 px-4 py-4 sm:px-6">{{ $routers->links() }}</div>
        @endif
    </section>
@endsection

@extends('layouts.portal')

@section('title', 'Connect a router')

@section('content')
    <div class="max-w-3xl">
        <a class="text-sm font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.routers.index') }}">← Routers</a>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950">Connect a MikroTik router</h1>
        <p class="mt-2 text-sm leading-6 text-slate-600">Select the location this device belongs to. We’ll generate a short-lived setup command for its RouterOS terminal.</p>

        @if($locations->isEmpty())
            <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm leading-6 text-amber-950">
                Create an active location before connecting a router.
                <a class="ml-1 font-bold underline" href="{{ route('portal.locations.create') }}">Add a location</a>
            </div>
        @else
            <form class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" method="POST" action="{{ route('portal.routers.store') }}">
                @csrf
                <div>
                    <label class="form-label" for="location_id">Location</label>
                    <select class="form-control" id="location_id" name="location_id" required>
                        <option value="">Choose a location</option>
                        @foreach($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('location_id') == $location->id)>{{ $location->name }}{{ $location->city ? ' · '.$location->city : '' }}</option>
                        @endforeach
                    </select>
                    @error('location_id')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="router_name">Display name <span class="font-normal text-slate-500">(optional)</span></label>
                    <input class="form-control" id="router_name" name="router_name" type="text" value="{{ old('router_name') }}" placeholder="For example, Main office router">
                    @error('router_name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div class="rounded-xl bg-brand-50 p-4 text-sm leading-6 text-slate-700">
                    <p class="font-semibold text-brand-950">Before you continue</p>
                    <p class="mt-1">Use a trusted admin session on the target MikroTik. The generated command expires after two hours and should not be shared.</p>
                </div>
                <button class="button-primary" type="submit">Generate temporary command</button>
            </form>
        @endif
    </div>
@endsection

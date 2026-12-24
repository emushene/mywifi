@extends('layouts.portal')

@section('title', $isEditing ? 'Edit package' : 'Create package')

@section('content')
    <div class="max-w-3xl">
        <a class="text-sm font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.packages.index') }}">← Packages</a>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950">{{ $isEditing ? 'Edit Wi-Fi package' : 'Create Wi-Fi package' }}</h1>
        <p class="mt-2 text-sm text-slate-600">Set up the access plan customers will see at this location.</p>

        <form class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" method="POST" action="{{ $isEditing ? route('portal.packages.update', $package->id) : route('portal.packages.store') }}">
            @csrf
            @if($isEditing) @method('PUT') @endif
            <div>
                <label class="form-label" for="location_id">Location</label>
                <select class="form-control" id="location_id" name="location_id" required>
                    <option value="">Choose a location</option>
                    @foreach($locations as $location)
                        <option value="{{ $location->id }}" @selected(old('location_id', $package->location_id) == $location->id)>{{ $location->name }}</option>
                    @endforeach
                </select>
                @error('location_id')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label" for="name">Package name</label>
                <input class="form-control" id="name" name="name" type="text" value="{{ old('name', $package->name) }}" required>
                @error('name')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label" for="description">Description <span class="font-normal text-slate-500">(optional)</span></label>
                <input class="form-control" id="description" name="description" type="text" value="{{ old('description', $package->description) }}">
                @error('description')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="price">Price (KSh)</label>
                    <input class="form-control" id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $package->price) }}" required>
                    @error('price')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="validity_minutes">Validity (minutes)</label>
                    <input class="form-control" id="validity_minutes" name="validity_minutes" type="number" min="1" value="{{ old('validity_minutes', $package->validity_minutes) }}" required>
                    @error('validity_minutes')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="download_speed">Download speed (Mbps)</label>
                    <input class="form-control" id="download_speed" name="download_speed" type="number" min="1" value="{{ old('download_speed', $package->download_speed ?: 5) }}" required>
                    @error('download_speed')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="upload_speed">Upload speed (Mbps)</label>
                    <input class="form-control" id="upload_speed" name="upload_speed" type="number" min="1" value="{{ old('upload_speed', $package->upload_speed ?: 2) }}" required>
                    @error('upload_speed')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <input type="hidden" name="is_active" value="0">
            <label class="flex items-center gap-3 text-sm font-medium text-slate-700">
                <input class="size-4 rounded border-slate-300 text-brand-800 focus:ring-brand-700" name="is_active" type="checkbox" value="1" @checked(old('is_active', $package->exists ? $package->is_active : true))>
                Package is available to customers
            </label>
            @error('is_active')<p class="form-error">{{ $message }}</p>@enderror
            <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                <button class="button-primary" type="submit">{{ $isEditing ? 'Save changes' : 'Create package' }}</button>
                <a class="button-secondary" href="{{ route('portal.packages.index') }}">Cancel</a>
            </div>
        </form>
    </div>
@endsection

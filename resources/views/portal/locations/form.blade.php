@extends('layouts.portal')

@section('title', $isEditing ? 'Edit location' : 'Add location')

@section('content')
    <div class="max-w-3xl">
        <a class="text-sm font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.locations.index') }}">← Locations</a>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950">{{ $isEditing ? 'Edit location' : 'Add a location' }}</h1>
        <p class="mt-2 text-sm text-slate-600">Location details are visible only to members of your organization.</p>

        <form class="mt-6 space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" method="POST" action="{{ $isEditing ? route('portal.locations.update', $location->id) : route('portal.locations.store') }}">
            @csrf
            @if($isEditing) @method('PUT') @endif
            <div>
                <label class="form-label" for="name">Location name</label>
                <input class="form-control" id="name" name="name" type="text" value="{{ old('name', $location->name) }}" required>
                @error('name')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label" for="address">Street address</label>
                <input class="form-control" id="address" name="address" type="text" value="{{ old('address', $location->address) }}">
                @error('address')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label" for="city">City or town</label>
                <input class="form-control" id="city" name="city" type="text" value="{{ old('city', $location->city) }}">
                @error('city')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label class="form-label" for="contact_person">Contact person</label>
                    <input class="form-control" id="contact_person" name="contact_person" type="text" value="{{ old('contact_person', $location->contact_person) }}">
                    @error('contact_person')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="contact_phone">Contact phone</label>
                    <input class="form-control" id="contact_phone" name="contact_phone" type="tel" value="{{ old('contact_phone', $location->contact_phone) }}">
                    @error('contact_phone')<p class="form-error">{{ $message }}</p>@enderror
                </div>
            </div>
            <div>
                <label class="form-label" for="contact_email">Contact email</label>
                <input class="form-control" id="contact_email" name="contact_email" type="email" value="{{ old('contact_email', $location->contact_email) }}">
                @error('contact_email')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            @if($isEditing)
                <input type="hidden" name="is_active" value="0">
                <label class="flex items-center gap-3 text-sm font-medium text-slate-700">
                    <input class="size-4 rounded border-slate-300 text-brand-800 focus:ring-brand-700" name="is_active" type="checkbox" value="1" @checked(old('is_active', $location->is_active))>
                    Location is active
                </label>
            @endif
            <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                <button class="button-primary" type="submit">{{ $isEditing ? 'Save changes' : 'Create location' }}</button>
                <a class="button-secondary" href="{{ route('portal.locations.index') }}">Cancel</a>
            </div>
        </form>
    </div>
@endsection

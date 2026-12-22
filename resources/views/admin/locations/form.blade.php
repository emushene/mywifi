@csrf

@if($errors->any())
    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-900" role="alert">
        <h2 class="font-semibold">Please review the highlighted fields.</h2>
        <ul class="mt-2 list-inside list-disc space-y-1 text-sm">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div>
        <label class="form-label" for="name">Location name <span class="text-brand-700">*</span></label>
        <input class="form-control" id="name" type="text" name="name" value="{{ old('name', $location->name ?? '') }}" autocomplete="organization" required>
        @error('name') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="code">Location code <span class="text-brand-700">*</span></label>
        <input class="form-control" id="code" type="text" name="code" value="{{ old('code', $location->code ?? '') }}" required>
        @error('code') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label class="form-label" for="address">Street address</label>
        <input class="form-control" id="address" type="text" name="address" value="{{ old('address', $location->address ?? '') }}" autocomplete="street-address">
        @error('address') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="city">City or town</label>
        <input class="form-control" id="city" type="text" name="city" value="{{ old('city', $location->city ?? '') }}" autocomplete="address-level2">
        @error('city') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="contact_person">Contact person</label>
        <input class="form-control" id="contact_person" type="text" name="contact_person" value="{{ old('contact_person', $location->contact_person ?? '') }}" autocomplete="name">
        @error('contact_person') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="contact_phone">Contact phone</label>
        <input class="form-control" id="contact_phone" type="tel" name="contact_phone" value="{{ old('contact_phone', $location->contact_phone ?? '') }}" autocomplete="tel">
        @error('contact_phone') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="contact_email">Contact email</label>
        <input class="form-control" id="contact_email" type="email" name="contact_email" value="{{ old('contact_email', $location->contact_email ?? '') }}" autocomplete="email">
        @error('contact_email') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="is_active">Availability</label>
        <select class="form-control" id="is_active" name="is_active" required>
            <option value="1" {{ (string) old('is_active', $location->is_active ?? 1) === '1' ? 'selected' : '' }}>Active</option>
            <option value="0" {{ (string) old('is_active', $location->is_active ?? 1) === '0' ? 'selected' : '' }}>Inactive</option>
        </select>
        @error('is_active') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label class="form-label" for="notes">Internal notes</label>
        <textarea class="form-control min-h-32 resize-y" id="notes" name="notes" rows="4">{{ old('notes', $location->notes ?? '') }}</textarea>
        @error('notes') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

<div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
    <a class="button-secondary" href="{{ route('admin.locations.index') }}">Cancel</a>
    <button class="button-primary" type="submit">{{ $buttonText }}</button>
</div>

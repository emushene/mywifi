<form class="flex flex-col gap-6" method="POST" action="{{ $action }}">
    @csrf
    @if($method === 'PUT')
        @method('PUT')
    @endif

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
        <div class="sm:col-span-2">
            <label class="form-label" for="location_id">Service location <span class="text-brand-700">*</span></label>
            <select class="form-control" id="location_id" name="location_id" required>
                <option value="">Select a location</option>
                @foreach($locations as $location)
                    <option value="{{ $location->id }}" @selected(old('location_id', $package->location_id ?? '') == $location->id)>
                        {{ $location->name }}
                    </option>
                @endforeach
            </select>
            @error('location_id') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="name">Package name <span class="text-brand-700">*</span></label>
            <input class="form-control" id="name" type="text" name="name" value="{{ old('name', $package->name ?? '') }}" required>
            @error('name') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="price">Price (KSh) <span class="text-brand-700">*</span></label>
            <input class="form-control" id="price" type="number" name="price" min="0" step="0.01" value="{{ old('price', $package->price ?? '') }}" inputmode="decimal" required>
            @error('price') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label class="form-label" for="description">Description</label>
            <input class="form-control" id="description" type="text" name="description" value="{{ old('description', $package->description ?? '') }}">
            @error('description') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="validity_minutes">Validity <span class="text-brand-700">*</span></label>
            <div class="flex items-center gap-3">
                <input class="form-control" id="validity_minutes" type="number" name="validity_minutes" min="1" value="{{ old('validity_minutes', $package->validity_minutes ?? 60) }}" inputmode="numeric" required>
                <span class="shrink-0 text-sm font-medium text-slate-600">minutes</span>
            </div>
            <p class="form-hint">60 = 1 hour · 1,440 = 1 day · 10,080 = 7 days</p>
            @error('validity_minutes') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="is_active">Availability</label>
            <select class="form-control" id="is_active" name="is_active" required>
                <option value="1" @selected((string) old('is_active', $package->is_active ?? 1) === '1')>Active</option>
                <option value="0" @selected((string) old('is_active', $package->is_active ?? 1) === '0')>Inactive</option>
            </select>
            @error('is_active') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="download_speed">Download speed <span class="text-brand-700">*</span></label>
            <div class="flex items-center gap-3">
                <input class="form-control" id="download_speed" type="number" name="download_speed" min="1" value="{{ old('download_speed', $package->download_speed ?? 5) }}" inputmode="numeric" required>
                <span class="shrink-0 text-sm font-medium text-slate-600">Mbps</span>
            </div>
            @error('download_speed') <p class="form-error">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="form-label" for="upload_speed">Upload speed <span class="text-brand-700">*</span></label>
            <div class="flex items-center gap-3">
                <input class="form-control" id="upload_speed" type="number" name="upload_speed" min="1" value="{{ old('upload_speed', $package->upload_speed ?? 2) }}" inputmode="numeric" required>
                <span class="shrink-0 text-sm font-medium text-slate-600">Mbps</span>
            </div>
            @error('upload_speed') <p class="form-error">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
        <a class="button-secondary" href="{{ route('admin.packages.index') }}">Cancel</a>
        <button class="button-primary" type="submit">{{ $buttonText }}</button>
    </div>
</form>

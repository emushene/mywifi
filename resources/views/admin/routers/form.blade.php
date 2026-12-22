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
    <div class="sm:col-span-2">
        <label class="form-label" for="location_id">Service location <span class="text-brand-700">*</span></label>
        <select class="form-control" id="location_id" name="location_id" required>
            <option value="">Select a location</option>
            @foreach($locations as $location)
                <option value="{{ $location->id }}" {{ (string) old('location_id', $router->location_id ?? '') === (string) $location->id ? 'selected' : '' }}>
                    {{ $location->name }}
                </option>
            @endforeach
        </select>
        @error('location_id') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="name">Router name <span class="text-brand-700">*</span></label>
        <input class="form-control" id="name" type="text" name="name" value="{{ old('name', $router->name ?? '') }}" required>
        @error('name') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="model">Router model</label>
        <input class="form-control" id="model" type="text" name="model" value="{{ old('model', $router->model ?? '') }}">
        @error('model') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="host">Management IP address or hostname <span class="text-brand-700">*</span></label>
        <input class="form-control" id="host" type="text" name="host" value="{{ old('host', $router->host ?? '') }}" autocapitalize="off" spellcheck="false" required>
        @error('host') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="api_port">RouterOS API port <span class="text-brand-700">*</span></label>
        <input class="form-control" id="api_port" type="number" name="api_port" value="{{ old('api_port', $router->api_port ?? 8728) }}" min="1" max="65535" inputmode="numeric" required>
        @error('api_port') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="username">Username <span class="text-brand-700">*</span></label>
        <input class="form-control" id="username" type="text" name="username" value="{{ old('username', $router->username ?? '') }}" autocomplete="username" required>
        @error('username') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="password">Password {{ isset($router) ? '' : '*' }}</label>
        <input class="form-control" id="password" type="password" name="password" autocomplete="new-password" {{ isset($router) ? '' : 'required' }}>
        @if(isset($router))
            <p class="form-hint">Leave blank to keep the current password.</p>
        @endif
        @error('password') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="use_ssl">Secure API connection</label>
        <select class="form-control" id="use_ssl" name="use_ssl" required>
            <option value="0" {{ (string) old('use_ssl', $router->use_ssl ?? 0) === '0' ? 'selected' : '' }}>Disabled</option>
            <option value="1" {{ (string) old('use_ssl', $router->use_ssl ?? 0) === '1' ? 'selected' : '' }}>Enabled</option>
        </select>
        @error('use_ssl') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="is_active">Availability</label>
        <select class="form-control" id="is_active" name="is_active" required>
            <option value="1" {{ (string) old('is_active', $router->is_active ?? 1) === '1' ? 'selected' : '' }}>Active</option>
            <option value="0" {{ (string) old('is_active', $router->is_active ?? 1) === '0' ? 'selected' : '' }}>Inactive</option>
        </select>
        @error('is_active') <p class="form-error">{{ $message }}</p> @enderror
    </div>
</div>

<div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
    <a class="button-secondary" href="{{ route('admin.routers.index') }}">Cancel</a>
    <button class="button-primary" type="submit">{{ $buttonText }}</button>
</div>

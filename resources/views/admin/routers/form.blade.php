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
        <input class="form-control" id="name" type="text" name="name" value="{{ old('name', $router->name ?? '') }}" placeholder="e.g. Nairobi Main Router" required>
        @error('name') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="model">Router model</label>
        <input class="form-control" id="model" type="text" name="model" value="{{ old('model', $router->model ?? '') }}" placeholder="e.g. RB4011iGS+ or hAP ac3">
        @error('model') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="host">Router IP (Private WireGuard IP) <span class="text-brand-700">*</span></label>
        <input class="form-control" id="host" type="text" name="host" value="{{ old('host', $router->host ?? '') }}" placeholder="e.g. 10.99.0.2" autocapitalize="off" spellcheck="false" required>
        <p class="form-hint">Private WireGuard tunnel IP assigned to this router (API is never exposed publicly).</p>
        @error('host') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="api_port">API port <span class="text-brand-700">*</span></label>
        <input class="form-control" id="api_port" type="number" name="api_port" value="{{ old('api_port', $router->api_port ?? 8728) }}" min="1" max="65535" inputmode="numeric" required>
        <p class="form-hint">RouterOS API port over the private VPN (8728 or 8729 for API-SSL).</p>
        @error('api_port') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="username">API username (Dedicated account) <span class="text-brand-700">*</span></label>
        <input class="form-control" id="username" type="text" name="username" value="{{ old('username', $router->username ?? 'devices_api') }}" autocomplete="username" required>
        <p class="form-hint">Use a dedicated Devices API user, not the main MikroTik admin account.</p>
        @error('username') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="password">API password {{ isset($router) ? '' : '*' }}</label>
        <input class="form-control" id="password" type="password" name="password" autocomplete="new-password" {{ isset($router) ? '' : 'required' }}>
        <p class="form-hint">{{ isset($router) ? 'Stored encrypted. Leave blank to keep current password.' : 'Stored encrypted in the Devices database.' }}</p>
        @error('password') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div class="sm:col-span-2">
        <label class="form-label" for="vpn_public_key">Router WireGuard public key (optional)</label>
        <input class="form-control font-mono text-sm" id="vpn_public_key" type="text" name="vpn_public_key" value="{{ old('vpn_public_key', $router->vpn_public_key ?? '') }}" placeholder="Paste the router's WireGuard interface public key for peer registration">
        @error('vpn_public_key') <p class="form-error">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="form-label" for="use_ssl">Secure API connection (SSL)</label>
        <select class="form-control" id="use_ssl" name="use_ssl" required>
            <option value="1" {{ (string) old('use_ssl', $router->use_ssl ?? 1) === '1' ? 'selected' : '' }}>Enabled (recommended over internet)</option>
            <option value="0" {{ (string) old('use_ssl', $router->use_ssl ?? 1) === '0' ? 'selected' : '' }}>Disabled</option>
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
    <details class="sm:col-span-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
        <summary class="cursor-pointer text-sm font-semibold text-slate-800">Optional HotSpot settings (auto-detected during onboarding)</summary>
        <div class="mt-4 grid gap-5 sm:grid-cols-2">
            <div>
                <label class="form-label" for="hotspot_server">HotSpot server name</label>
                <input class="form-control" id="hotspot_server" type="text" name="hotspot_server" value="{{ old('hotspot_server', $router->hotspot_server ?? '') }}" placeholder="hotspot1">
                @error('hotspot_server') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="form-label" for="hotspot_interface">HotSpot interface</label>
                <input class="form-control" id="hotspot_interface" type="text" name="hotspot_interface" value="{{ old('hotspot_interface', $router->hotspot_interface ?? '') }}" placeholder="bridge">
                @error('hotspot_interface') <p class="form-error">{{ $message }}</p> @enderror
            </div>
            <div class="sm:col-span-2">
                <label class="form-label" for="hotspot_url">HotSpot login URL</label>
                <input class="form-control" id="hotspot_url" type="url" name="hotspot_url" value="{{ old('hotspot_url', $router->hotspot_url ?? '') }}" placeholder="http://192.168.88.1/login">
                <p class="form-hint">Optional captive-portal login endpoint on the router.</p>
                @error('hotspot_url') <p class="form-error">{{ $message }}</p> @enderror
            </div>
        </div>
    </details>
</div>

<div class="flex flex-col-reverse gap-3 border-t border-slate-200 pt-5 sm:flex-row sm:justify-end">
    <a class="button-secondary" href="{{ route('admin.routers.index') }}">Cancel</a>
    <button class="button-primary" type="submit">{{ $buttonText }}</button>
</div>

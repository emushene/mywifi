@extends('layouts.portal-auth')

@section('title', 'Create client account')

@section('content')
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">{{ $invitation ? 'Team invitation' : 'Get started' }}</p>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950">{{ $invitation ? 'Join '.$invitation->organization->name : 'Create your client account' }}</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">
            @if($invitation)
                Create and verify your account to join this organization’s network team.
            @else
                Set up your organization and first location. You can add routers and manage Wi-Fi from your portal.
            @endif
        </p>

        @if($existingAccount)
            <div class="mt-6 rounded-xl border border-sky-200 bg-sky-50 p-4 text-sm leading-6 text-sky-950">
                An account already exists for {{ $invitation->email }}. Sign in with that account to accept the invitation.
                <a class="mt-3 inline-flex font-bold text-brand-800 underline" href="{{ route('portal.login', ['invite' => $inviteToken, 'email' => $invitation->email]) }}">Sign in to accept</a>
            </div>
        @else
            <form class="mt-7 space-y-5" method="POST" action="{{ route('portal.register.store', $inviteToken !== '' ? ['invite' => $inviteToken] : []) }}">
                @csrf
                @if($inviteToken !== '')
                    <input type="hidden" name="invite_token" value="{{ $inviteToken }}">
                @endif
                <div>
                    <label class="form-label" for="name">Your name</label>
                    <input class="form-control" id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required>
                    @error('name')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="email">Email address</label>
                    <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $invitation?->email) }}" autocomplete="email" @if($invitation) readonly @endif required>
                    @error('email')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                @unless($invitation)
                    <div>
                        <label class="form-label" for="business_name">Business or organization name</label>
                        <input class="form-control" id="business_name" name="business_name" type="text" value="{{ old('business_name') }}" autocomplete="organization" required>
                        @error('business_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="location_name">First location name</label>
                        <input class="form-control" id="location_name" name="location_name" type="text" value="{{ old('location_name') }}" placeholder="For example, Nairobi CBD" required>
                        @error('location_name')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="form-label" for="city">City or town <span class="font-normal text-slate-500">(optional)</span></label>
                        <input class="form-control" id="city" name="city" type="text" value="{{ old('city') }}" autocomplete="address-level2">
                        @error('city')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                @endunless
                <div>
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" id="password" name="password" type="password" autocomplete="new-password" required>
                    <p class="form-hint">Use at least 12 characters.</p>
                    @error('password')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="form-label" for="password_confirmation">Confirm password</label>
                    <input class="form-control" id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required>
                </div>
                <button class="button-primary w-full" type="submit">Create account</button>
            </form>
        @endif

        <p class="mt-6 text-center text-sm text-slate-600">
            Already have an account? <a class="font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.login') }}">Sign in</a>
        </p>
    </section>
@endsection

@extends('layouts.portal-auth')

@section('title', 'Client sign in')

@section('content')
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Client portal</p>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950">Sign in to your network</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">Manage your locations, routers, Wi-Fi packages and team access.</p>

        <form class="mt-7 space-y-5" method="POST" action="{{ route('portal.login.store') }}">
            @csrf
            @if(request()->query('invite'))
                <input type="hidden" name="invite_token" value="{{ request()->query('invite') }}">
            @endif
            <div>
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email', request()->query('email')) }}" autocomplete="username" required autofocus>
                @error('email')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label" for="password">Password</label>
                <input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required>
                @error('password')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <label class="flex items-center gap-3 text-sm text-slate-600">
                <input class="size-4 rounded border-slate-300 text-brand-800 focus:ring-brand-700" name="remember" type="checkbox" value="1">
                Keep me signed in
            </label>
            <button class="button-primary w-full" type="submit">Sign in</button>
        </form>

        <p class="mt-6 text-center text-sm text-slate-600">
            New to SwordTech? <a class="font-bold text-brand-800 hover:text-brand-950" href="{{ route('portal.register') }}">Create a client account</a>
        </p>
    </section>
@endsection

@extends('layouts.portal-auth')

@section('title', 'Verify your email')

@section('content')
    <section class="rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-sm sm:p-9">
        <span class="mx-auto flex size-14 items-center justify-center rounded-2xl bg-brand-50 text-2xl text-brand-800" aria-hidden="true">@</span>
        <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-brand-950">Verify your email address</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Open it to activate your client portal account.</p>
        <form class="mt-6" method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button class="button-primary w-full" type="submit">Send a new verification link</button>
        </form>
        <form class="mt-3" method="POST" action="{{ route('portal.logout') }}">
            @csrf
            <button class="button-secondary w-full" type="submit">Sign out</button>
        </form>
    </section>
@endsection

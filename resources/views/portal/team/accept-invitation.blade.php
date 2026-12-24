@extends('layouts.portal-auth')

@section('title', 'Accept organization invitation')

@section('content')
    <section class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-9">
        <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Team invitation</p>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950">Join {{ $invitation->organization->name }}</h1>
        <p class="mt-3 text-sm leading-6 text-slate-600">You are signed in as {{ auth()->user()->email }}. Accepting will give you the {{ $invitation->role }} role in this organization.</p>
        <form class="mt-7" method="POST" action="{{ route('portal.invitation.accept', ['token' => $token]) }}">
            @csrf
            <button class="button-primary w-full" type="submit">Accept invitation</button>
        </form>
        <p class="mt-5 text-center text-xs leading-5 text-slate-500">Only accept if you recognize this organization and expected the invitation.</p>
    </section>
@endsection

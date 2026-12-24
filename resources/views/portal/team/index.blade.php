@extends('layouts.portal')

@section('title', 'Team')

@section('content')
    <h1 class="text-3xl font-extrabold tracking-tight text-brand-950">Team access</h1>
    <p class="mt-2 text-sm text-slate-600">Invite people to manage {{ $organization->name }} with role-based access.</p>

    <section class="mt-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <h2 class="font-bold text-brand-950">Invite a team member</h2>
        <form class="mt-4 grid gap-4 sm:grid-cols-[1fr_14rem_auto] sm:items-end" method="POST" action="{{ route('portal.team.invitations.store') }}">
            @csrf
            <div>
                <label class="form-label" for="email">Email address</label>
                <input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
                @error('email')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="form-label" for="role">Role</label>
                <select class="form-control" id="role" name="role" required>
                    <option value="manager" @selected(old('role') === 'manager')>Manager</option>
                    <option value="technician" @selected(old('role') === 'technician')>Technician</option>
                </select>
                @error('role')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <button class="button-primary" type="submit">Send invitation</button>
        </form>
        <p class="mt-4 text-xs leading-5 text-slate-500">Invitations expire after seven days. The invited person must verify their email before gaining access.</p>
    </section>

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-bold text-brand-950">Organization members</h2>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($members as $member)
                <div class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900">{{ $member->name }}</p>
                        <p class="mt-1 truncate text-sm text-slate-500">{{ $member->email }}</p>
                    </div>
                    @if($member->organization_role === 'owner')
                        <span class="w-fit rounded-full bg-brand-50 px-3 py-1 text-xs font-bold capitalize text-brand-800">Owner</span>
                    @else
                        <div class="flex flex-wrap items-center gap-3">
                            <form class="flex items-center gap-2" method="POST" action="{{ route('portal.team.members.update', $member->id) }}">
                                @csrf
                                @method('PUT')
                                <label class="sr-only" for="member-role-{{ $member->id }}">Role for {{ $member->name }}</label>
                                <select class="min-h-10 rounded-lg border border-slate-300 bg-white px-3 text-sm" id="member-role-{{ $member->id }}" name="role">
                                    <option value="manager" @selected($member->organization_role === 'manager')>Manager</option>
                                    <option value="technician" @selected($member->organization_role === 'technician')>Technician</option>
                                </select>
                                <button class="text-sm font-bold text-brand-800 hover:text-brand-950" type="submit">Save role</button>
                            </form>
                            <form method="POST" action="{{ route('portal.team.members.destroy', $member->id) }}" onsubmit="return confirm('Remove this member from your organization?')">
                                @csrf
                                @method('DELETE')
                                <button class="text-sm font-semibold text-red-700 hover:text-red-900" type="submit">Remove</button>
                            </form>
                        </div>
                    @endif
                </div>
            @empty
                <p class="px-5 py-8 text-sm text-slate-500">No verified members are attached to this organization yet.</p>
            @endforelse
        </div>
    </section>

    <section class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 px-5 py-4">
            <h2 class="font-bold text-brand-950">Pending invitations</h2>
        </div>
        <div class="divide-y divide-slate-100">
            @forelse($invitations as $invitation)
                <div class="flex flex-col gap-4 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="truncate font-semibold text-slate-900">{{ $invitation->email }}</p>
                        <p class="mt-1 text-sm text-slate-500">
                            {{ ucfirst($invitation->role) }} · expires {{ $invitation->expires_at->format('d M Y') }}
                            @if($invitation->reservedUser)
                                · account created, email not verified yet
                            @endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('portal.team.invitations.destroy', $invitation->id) }}" onsubmit="return confirm('Revoke this invitation?')">
                        @csrf
                        @method('DELETE')
                        <button class="text-sm font-semibold text-red-700 hover:text-red-900" type="submit">Revoke</button>
                    </form>
                </div>
            @empty
                <p class="px-5 py-8 text-sm text-slate-500">No pending invitations.</p>
            @endforelse
        </div>
    </section>
@endsection

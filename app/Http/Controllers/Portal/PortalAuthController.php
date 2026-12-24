<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalAuthController extends Controller
{
    public function showLogin(): View
    {
        return view('portal.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ]);

        $key = 'portal-login|'.$validated['email'].'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([
                'email' => 'Too many sign-in attempts. Please try again in '
                    .RateLimiter::availableIn($key).' seconds.',
            ]);
        }

        $user = User::query()
            ->where('email', $validated['email'])
            ->where('is_admin', false)
            ->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            RateLimiter::hit($key, 60);

            throw ValidationException::withMessages([
                'email' => 'The supplied client account credentials are incorrect.',
            ]);
        }

        $inviteToken = trim((string) $request->input('invite_token', ''));
        if ($inviteToken !== '') {
            $invitation = $this->availableInvitation($inviteToken);

            if (
                Str::lower($invitation->email) !== $user->email
                || ($user->organization_id !== null && $user->organization_id !== $invitation->organization_id)
                || ! $invitation->organization->is_active
            ) {
                throw ValidationException::withMessages([
                    'email' => 'This account cannot accept the selected organization invitation.',
                ]);
            }
        } elseif (! $user->organization_id || ! $user->organization?->is_active) {
            throw ValidationException::withMessages([
                'email' => 'This account is not associated with an active client organization.',
            ]);
        }

        RateLimiter::clear($key);
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        if (! $user->hasVerifiedEmail()) {
            if ($inviteToken !== '') {
                $request->session()->put('portal.pending_invitation_token', $inviteToken);
            }

            return redirect()->route('verification.notice');
        }

        if ($inviteToken !== '') {
            return redirect()->route('portal.invitation.show', ['token' => $inviteToken]);
        }

        return redirect()->intended(route('portal.dashboard'));
    }

    public function showRegistration(Request $request): View
    {
        $inviteToken = trim((string) $request->query('invite', ''));
        $invitation = $inviteToken === '' ? null : $this->availableInvitation($inviteToken);
        $existingAccount = $invitation
            ? User::query()->where('email', Str::lower($invitation->email))->exists()
            : false;

        return view('portal.auth.register', compact('invitation', 'inviteToken', 'existingAccount'));
    }

    public function register(Request $request): RedirectResponse
    {
        $inviteToken = trim((string) $request->input('invite_token', $request->query('invite', '')));
        $invitation = $inviteToken === '' ? null : $this->availableInvitation($inviteToken);

        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'business_name' => [$invitation ? 'nullable' : 'required', 'string', 'max:255'],
            'location_name' => [$invitation ? 'nullable' : 'required', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        if ($invitation && Str::lower($invitation->email) !== $validated['email']) {
            throw ValidationException::withMessages([
                'email' => 'Use the email address this organization invitation was sent to.',
            ]);
        }

        $user = DB::transaction(function () use ($invitation, $validated): User {
            if ($invitation) {
                $invitation = OrganizationInvitation::query()
                    ->whereKey($invitation->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $invitation->isPending() || $invitation->reserved_user_id !== null) {
                    throw ValidationException::withMessages([
                        'invite_token' => 'This organization invitation is no longer available.',
                    ]);
                }

                $user = User::create([
                    'name' => $validated['name'],
                    'email' => $validated['email'],
                    'password' => $validated['password'],
                ]);
                $user->organization()->associate($invitation->organization);
                $user->organization_role = $invitation->role;
                $user->save();

                $invitation->update(['reserved_user_id' => $user->id]);

                return $user;
            }

            $organization = Organization::create([
                'name' => $validated['business_name'],
                'is_active' => true,
            ]);

            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
            ]);
            $user->organization()->associate($organization);
            $user->organization_role = 'owner';
            $user->save();

            $organization->locations()->create([
                'name' => $validated['location_name'],
                'code' => Str::upper(Str::random(10)),
                'city' => $validated['city'] ?? null,
                'is_active' => true,
            ]);

            return $user;
        });

        event(new Registered($user));
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()
            ->route('verification.notice')
            ->with('status', 'Check your email for a verification link before opening your client portal.');
    }

    public function verificationNotice(): View
    {
        return view('portal.auth.verify-email');
    }

    public function verify(EmailVerificationRequest $request): RedirectResponse
    {
        $user = $request->user();
        $request->fulfill();

        $user->reservedOrganizationInvitations()
            ->whereNull('accepted_at')
            ->first()
            ?->update(['accepted_at' => now()]);

        $inviteToken = $request->session()->pull('portal.pending_invitation_token');
        if ($inviteToken) {
            return redirect()->route('portal.invitation.show', ['token' => $inviteToken]);
        }

        return redirect()->route('portal.dashboard');
    }

    public function resendVerification(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->route('portal.dashboard');
        }

        $request->user()->sendEmailVerificationNotification();

        return back()->with('status', 'A new verification link has been sent.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('portal.login');
    }

    private function availableInvitation(string $token): OrganizationInvitation
    {
        return OrganizationInvitation::query()
            ->with('organization')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->whereNull('reserved_user_id')
            ->where('expires_at', '>', now())
            ->firstOrFail();
    }
}

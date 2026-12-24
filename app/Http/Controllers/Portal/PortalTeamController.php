<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\User;
use App\Notifications\OrganizationInvitationNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalTeamController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureOwner($request);
        $organization = $request->user()->organization;
        $members = $organization->users()
            ->whereNotNull('email_verified_at')
            ->orderBy('name')
            ->get();
        $invitations = $organization->invitations()
            ->with(['invitedBy', 'reservedUser'])
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->latest()
            ->get();

        return view('portal.team.index', compact('organization', 'members', 'invitations'));
    }

    public function invite(Request $request): RedirectResponse
    {
        $this->ensureOwner($request);

        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', 'in:manager,technician'],
        ]);

        $token = Str::random(64);
        $invitation = DB::transaction(function () use ($request, $validated, $token): OrganizationInvitation {
            $organization = Organization::query()
                ->lockForUpdate()
                ->findOrFail($request->user()->organization_id);

            $existingUser = User::query()->where('email', $validated['email'])->first();
            if (
                $existingUser?->is_admin
                || $existingUser?->organization_id === $organization->id
                || ($existingUser?->organization_id !== null)
            ) {
                throw ValidationException::withMessages([
                    'email' => 'This email is already assigned to an account in another organization or is already a member.',
                ]);
            }

            $pendingInvitation = $organization->invitations()
                ->where('email', $validated['email'])
                ->whereNull('accepted_at')
                ->where('expires_at', '>', now())
                ->exists();

            if ($pendingInvitation) {
                throw ValidationException::withMessages([
                    'email' => 'An active invitation already exists for this email address.',
                ]);
            }

            return $organization->invitations()->create([
                'email' => $validated['email'],
                'role' => $validated['role'],
                'token_hash' => hash('sha256', $token),
                'invited_by_user_id' => $request->user()->id,
                'expires_at' => now()->addDays(7),
            ]);
        });

        Notification::route('mail', $invitation->email)
            ->notify(new OrganizationInvitationNotification($invitation->organization->name, $token));

        return redirect()
            ->route('portal.team.index')
            ->with('success', 'Invitation sent to '.$invitation->email.'.');
    }

    public function updateMember(Request $request, int $userId): RedirectResponse
    {
        $this->ensureOwner($request);
        $validated = $request->validate([
            'role' => ['required', 'in:manager,technician'],
        ]);

        $member = $request->user()->organization->users()
            ->where('is_admin', false)
            ->where('organization_role', '!=', 'owner')
            ->findOrFail($userId);
        $member->organization_role = $validated['role'];
        $member->save();

        return back()->with('success', 'Team member role updated.');
    }

    public function removeMember(Request $request, int $userId): RedirectResponse
    {
        $this->ensureOwner($request);

        $member = $request->user()->organization->users()
            ->where('is_admin', false)
            ->where('organization_role', '!=', 'owner')
            ->findOrFail($userId);
        $member->organization()->dissociate();
        $member->organization_role = null;
        $member->save();

        return back()->with('success', 'Team member removed from this organization.');
    }

    public function revokeInvitation(Request $request, int $invitationId): RedirectResponse
    {
        $this->ensureOwner($request);
        $invitation = $request->user()->organization->invitations()
            ->whereNull('accepted_at')
            ->findOrFail($invitationId);

        if ($invitation->reservedUser) {
            $invitation->reservedUser->organization()->dissociate();
            $invitation->reservedUser->organization_role = null;
            $invitation->reservedUser->save();
        }

        $invitation->delete();

        return back()->with('success', 'Invitation revoked.');
    }

    public function showInvitation(Request $request, string $token): View
    {
        $invitation = $this->availableInvitation($token);

        abort_unless(
            Str::lower($invitation->email) === $request->user()->email
                && ! $request->user()->is_admin
                && $request->user()->organization_id === null
                && $invitation->organization->is_active,
            403
        );

        return view('portal.team.accept-invitation', compact('invitation', 'token'));
    }

    public function acceptInvitation(Request $request, string $token): RedirectResponse
    {
        $invitation = $this->availableInvitation($token);
        $user = $request->user();

        abort_unless(
            Str::lower($invitation->email) === $user->email
                && ! $user->is_admin
                && $user->organization_id === null
                && $invitation->organization->is_active,
            403
        );

        DB::transaction(function () use ($invitation, $user): void {
            $lockedInvitation = OrganizationInvitation::query()
                ->whereKey($invitation->id)
                ->lockForUpdate()
                ->firstOrFail();
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if (
                ! $lockedInvitation->isPending()
                || $lockedInvitation->reserved_user_id !== null
                || $lockedUser->organization_id !== null
            ) {
                abort(403);
            }

            $lockedUser->organization()->associate($lockedInvitation->organization);
            $lockedUser->organization_role = $lockedInvitation->role;
            $lockedUser->save();

            $lockedInvitation->update([
                'reserved_user_id' => $lockedUser->id,
                'accepted_at' => now(),
            ]);
        });

        return redirect()->route('portal.dashboard')->with('success', 'You joined '.$invitation->organization->name.'.');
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

    private function ensureOwner(Request $request): void
    {
        abort_unless($request->user()->hasOrganizationRole('owner'), 403);
    }
}

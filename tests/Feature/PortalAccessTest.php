<?php

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiSession;
use App\Notifications\OrganizationInvitationNotification;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class PortalAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_registration_creates_an_organization_and_requires_email_verification(): void
    {
        Notification::fake();

        $this->post(route('portal.register.store'), [
            'name' => 'Amina Operator',
            'email' => 'amina@example.test',
            'business_name' => 'Amina Networks',
            'location_name' => 'Nairobi CBD',
            'city' => 'Nairobi',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertRedirect(route('verification.notice'));

        $user = User::query()->where('email', 'amina@example.test')->firstOrFail();
        $organization = $user->organization;

        $this->assertNotNull($organization);
        $this->assertSame('owner', $user->organization_role);
        $this->assertDatabaseHas('organizations', [
            'id' => $organization->id,
            'name' => 'Amina Networks',
        ]);
        $this->assertDatabaseHas('locations', [
            'organization_id' => $organization->id,
            'name' => 'Nairobi CBD',
            'city' => 'Nairobi',
        ]);

        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get(route('portal.dashboard'))
            ->assertRedirect(route('verification.notice'));
    }

    public function test_invited_user_gets_the_invited_role_after_verifying_their_email(): void
    {
        Notification::fake();
        $organization = Organization::factory()->create(['name' => 'Coastal Wi-Fi']);
        $owner = $this->createUser($organization, 'owner');

        $this->actingAs($owner)->post(route('portal.team.invitations.store'), [
            'email' => 'tech@example.test',
            'role' => 'technician',
        ])->assertRedirect(route('portal.team.index'));

        $invitation = OrganizationInvitation::query()->firstOrFail();
        $inviteToken = null;
        Notification::assertSentOnDemand(
            OrganizationInvitationNotification::class,
            function (OrganizationInvitationNotification $notification) use (&$inviteToken): bool {
                $inviteToken = $notification->inviteToken;

                return true;
            }
        );

        $this->assertNotNull($inviteToken);
        $this->assertSame(hash('sha256', $inviteToken), $invitation->token_hash);

        auth()->logout();
        $this->get(route('portal.register', ['invite' => $inviteToken]))
            ->assertOk()
            ->assertSee('Coastal Wi-Fi');

        $this->post(route('portal.register.store', ['invite' => $inviteToken]), [
            'invite_token' => $inviteToken,
            'name' => 'Tech Member',
            'email' => 'tech@example.test',
            'password' => 'correct-horse-battery',
            'password_confirmation' => 'correct-horse-battery',
        ])->assertRedirect(route('verification.notice'));

        $member = User::query()->where('email', 'tech@example.test')->firstOrFail();
        $this->assertSame($organization->id, $member->organization_id);
        $this->assertSame('technician', $member->organization_role);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(30),
            [
                'id' => $member->id,
                'hash' => sha1($member->getEmailForVerification()),
            ]
        );

        $this->get($verificationUrl)
            ->assertRedirect(route('portal.dashboard'));

        $this->assertNotNull($invitation->fresh()->accepted_at);
        $this->assertNotNull($member->fresh()->email_verified_at);
        $this->get(route('portal.dashboard'))->assertOk();
    }

    public function test_client_portal_scopes_locations_routers_and_packages_to_the_authenticated_organization(): void
    {
        $organization = Organization::factory()->create(['name' => 'Client One']);
        $otherOrganization = Organization::factory()->create(['name' => 'Client Two']);
        $owner = $this->createUser($organization, 'owner');
        $location = $this->createLocation($organization, 'Client One Location');
        $otherLocation = $this->createLocation($otherOrganization, 'Private Other Location');
        $router = $this->createRouter($location, ['password' => 'router-password-must-not-leak']);
        $otherRouter = $this->createRouter($otherLocation);
        $package = $this->createPackage($location, 'Client One Plan');
        $otherPackage = $this->createPackage($otherLocation, 'Private Other Plan');

        $this->actingAs($owner)
            ->get(route('portal.dashboard'))
            ->assertOk()
            ->assertSee('Client One Location')
            ->assertDontSee('Private Other Location');

        $this->get(route('portal.routers.show', $otherRouter->id))
            ->assertNotFound();

        $this->get(route('portal.packages.edit', $otherPackage->id))
            ->assertNotFound();

        $this->get(route('portal.routers.show', $router->id))
            ->assertOk()
            ->assertDontSee('router-password-must-not-leak');

        $this->post(route('portal.routers.store'), [
            'location_id' => $otherLocation->id,
            'router_name' => 'Foreign router',
        ])->assertSessionHasErrors('location_id');

        $this->post(route('portal.packages.store'), [
            'location_id' => $otherLocation->id,
            'name' => 'Foreign package',
            'price' => 10,
            'validity_minutes' => 30,
            'download_speed' => 5,
            'upload_speed' => 2,
            'is_active' => 1,
        ])->assertSessionHasErrors('location_id');

        $this->assertDatabaseMissing('packages', ['name' => 'Foreign package']);
        $this->assertSame($organization->id, $package->location->organization_id);
    }

    public function test_technician_cannot_manage_organization_members_or_create_locations(): void
    {
        $organization = Organization::factory()->create();
        $technician = $this->createUser($organization, 'technician');

        $this->actingAs($technician)
            ->get(route('portal.team.index'))
            ->assertForbidden();

        $this->post(route('portal.locations.store'), [
            'name' => 'Not Authorized',
        ])->assertForbidden();

        $this->assertDatabaseMissing('locations', ['name' => 'Not Authorized']);
    }

    public function test_managers_can_create_locations_packages_and_router_onboarding_tokens(): void
    {
        $organization = Organization::factory()->create();
        $manager = $this->createUser($organization, 'manager');

        $this->actingAs($manager)->post(route('portal.locations.store'), [
            'name' => 'Westlands Cafe',
            'city' => 'Nairobi',
            'address' => 'Westlands',
        ])->assertRedirect(route('portal.locations.index'));

        $location = Location::query()->where('name', 'Westlands Cafe')->firstOrFail();
        $this->assertSame($organization->id, $location->organization_id);

        $this->post(route('portal.packages.store'), [
            'location_id' => $location->id,
            'name' => 'Two Hour Pass',
            'description' => 'Guest access',
            'price' => 30,
            'validity_minutes' => 120,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => 1,
        ])->assertRedirect(route('portal.packages.index'));

        $this->assertDatabaseHas('packages', [
            'location_id' => $location->id,
            'name' => 'Two Hour Pass',
        ]);

        $this->post(route('portal.routers.store'), [
            'location_id' => $location->id,
            'router_name' => 'Cafe gateway',
        ])->assertRedirect(route('portal.routers.index'))
            ->assertSessionHas('quick_onboard_command');

        $this->assertDatabaseHas('router_onboarding_tokens', [
            'location_id' => $location->id,
            'router_name' => 'Cafe gateway',
        ]);

        $this->get(route('portal.routers.index'))
            ->assertOk()
            ->assertSee('Temporary router setup command');
    }

    public function test_payment_and_session_views_only_show_this_organizations_activity(): void
    {
        $organization = Organization::factory()->create();
        $otherOrganization = Organization::factory()->create();
        $owner = $this->createUser($organization, 'owner');
        $location = $this->createLocation($organization, 'Own Cafe');
        $otherLocation = $this->createLocation($otherOrganization, 'Other Cafe');
        $package = $this->createPackage($location, 'Own Plan');
        $otherPackage = $this->createPackage($otherLocation, 'Other Plan');
        $router = $this->createRouter($location);

        $payment = $this->createPayment($location, $package, '254700000001');
        $otherPayment = $this->createPayment($otherLocation, $otherPackage, '254700000002');

        WifiSession::create([
            'payment_id' => $payment->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'phone_number' => $payment->phone_number,
            'hotspot_username' => 'own-session-user',
            'hotspot_password' => 'must-not-be-rendered',
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addHour(),
        ]);
        WifiSession::create([
            'payment_id' => $otherPayment->id,
            'package_id' => $otherPackage->id,
            'phone_number' => $otherPayment->phone_number,
            'hotspot_username' => 'other-session-user',
            'hotspot_password' => 'other-secret',
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($owner)
            ->get(route('portal.sessions.index'))
            ->assertOk()
            ->assertSee('254700000001')
            ->assertDontSee('254700000002')
            ->assertDontSee('must-not-be-rendered');

        $this->get(route('portal.payments.index'))
            ->assertOk()
            ->assertSee('254700000001')
            ->assertDontSee('254700000002');
    }

    public function test_owner_can_open_all_scoped_portal_management_screens(): void
    {
        $organization = Organization::factory()->create();
        $owner = $this->createUser($organization, 'owner');
        $location = $this->createLocation($organization, 'Main location');
        $router = $this->createRouter($location);
        $package = $this->createPackage($location, 'Day pass');

        $this->actingAs($owner);

        $routes = [
            route('portal.dashboard'),
            route('portal.locations.index'),
            route('portal.locations.create'),
            route('portal.locations.edit', $location->id),
            route('portal.routers.index'),
            route('portal.routers.create'),
            route('portal.routers.show', $router->id),
            route('portal.packages.index'),
            route('portal.packages.create'),
            route('portal.packages.edit', $package->id),
            route('portal.sessions.index'),
            route('portal.payments.index'),
            route('portal.team.index'),
        ];

        foreach ($routes as $route) {
            $this->get($route)->assertOk();
        }
    }

    private function createUser(Organization $organization, string $role): User
    {
        $user = User::factory()->create(['is_admin' => false]);
        $user->organization()->associate($organization);
        $user->organization_role = $role;
        $user->save();

        return $user;
    }

    private function createLocation(Organization $organization, string $name): Location
    {
        return Location::create([
            'organization_id' => $organization->id,
            'name' => $name,
            'code' => Str::upper(Str::random(10)),
            'is_active' => true,
        ]);
    }

    private function createRouter(Location $location, array $overrides = []): Router
    {
        return Router::create(array_merge([
            'location_id' => $location->id,
            'connection_mode' => 'api',
            'name' => 'Test router',
            'host' => '192.0.2.10',
            'api_port' => 8728,
            'username' => 'client_api',
            'password' => 'test-password',
            'use_ssl' => false,
            'is_active' => true,
        ], $overrides));
    }

    private function createPackage(Location $location, string $name): Package
    {
        return Package::create([
            'location_id' => $location->id,
            'name' => $name,
            'price' => 25,
            'validity_minutes' => 60,
            'download_speed' => 5,
            'upload_speed' => 2,
            'is_active' => true,
        ]);
    }

    private function createPayment(Location $location, Package $package, string $phoneNumber): Payment
    {
        return Payment::create([
            'public_id' => (string) Str::uuid(),
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => $phoneNumber,
            'amount' => 25,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
            'paid_at' => now(),
        ]);
    }
}

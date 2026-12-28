<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\ProvisionWifiAccessJob;
use App\Models\Location;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\User;
use App\Models\WifiSession;
use App\Services\Mikrotik\MikrotikService;
use App\Services\Mikrotik\RouterConnectionService;
use App\Services\Mikrotik\RouterProvisioningService;
use App\Services\Mikrotik\WifiAccessService;
use App\Services\Mpesa\DarajaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;
use Tests\TestCase;

class PlatformArchitectureTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    private function createLocation(): Location
    {
        return Location::create([
            'name' => 'Kilimani Cafe',
            'code' => 'KLM-01',
            'is_active' => true,
        ]);
    }

    public function test_mpesa_callback_dispatches_queued_provisioning_job(): void
    {
        Queue::fake();

        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => '1 Hour Pass',
            'price' => 25,
            'validity_minutes' => 60,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $payment = Payment::create([
            'public_id' => '44444444-4444-4444-4444-444444444444',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'amount' => 25,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'pending',
            'checkout_request_id' => 'ws_CO_queue_test',
        ]);

        $response = $this->postJson(route('mpesa.callback'), [
            'Body' => [
                'stkCallback' => [
                    'CheckoutRequestID' => 'ws_CO_queue_test',
                    'ResultCode' => 0,
                    'ResultDesc' => 'Accepted',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 25],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'ABC123XYZ'],
                            ['Name' => 'PhoneNumber', 'Value' => 254712345678],
                        ],
                    ],
                ],
            ],
        ]);

        $response->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);

        Queue::assertPushed(ProvisionWifiAccessJob::class, function (ProvisionWifiAccessJob $job) use ($payment): bool {
            return $job->paymentId === $payment->id;
        });
    }

    public function test_provisioning_service_builds_config_profile_and_captive_portal_html(): void
    {
        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => 'Daily Fast',
            'price' => 100,
            'validity_minutes' => 1440,
            'download_speed' => 15,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $router = Router::create([
            'location_id' => $location->id,
            'connection_mode' => 'api',
            'vpn_status' => 'connected',
            'name' => 'RB951G Gateway',
            'host' => '10.99.0.10',
            'api_port' => 8728,
            'username' => 'devices_api',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
        ]);

        $service = app(RouterProvisioningService::class);
        $profile = $service->ensureProfile($router);

        $this->assertSame($router->id, $profile->router_id);
        $snapshot = $service->buildDesiredSnapshot($router);
        $this->assertCount(1, $snapshot['packages']);
        $this->assertSame('1d00:00:00', $snapshot['packages'][0]['session_timeout']);
        $this->assertSame('mywifi-package-'.$package->id, $snapshot['packages'][0]['name']);

        $html = $service->generateCaptivePortalHtml($router);
        $this->assertStringContainsString('link-login-only', $html);
        $this->assertStringContainsString('name="mac"', $html);

        $script = $service->generateNetworkConfigScript($router);
        $this->assertStringContainsString('/ip firewall nat add chain=srcnat', $script);
        $this->assertStringContainsString('/ip hotspot walled-garden add', $script);
    }

    public function test_stale_unactivated_provisioned_sessions_expire(): void
    {
        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => 'Quick Pass',
            'price' => 10,
            'validity_minutes' => 30,
            'download_speed' => 5,
            'upload_speed' => 2,
            'is_active' => true,
        ]);

        $router = Router::create([
            'location_id' => $location->id,
            'connection_mode' => 'pull',
            'vpn_status' => 'connected',
            'name' => 'Pull Router',
            'host' => 'cgnat-pull',
            'api_port' => 8729,
            'username' => 'pull-agent',
            'password' => 'secret',
            'use_ssl' => true,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
        ]);

        $payment = Payment::create([
            'public_id' => '55555555-5555-5555-5555-555555555555',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'amount' => 10,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
        ]);

        $stale = WifiSession::create([
            'payment_id' => $payment->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'router_ip' => 'cgnat-pull',
            'hotspot_username' => 'mwstale12345',
            'hotspot_password' => 'secret-pass',
            'status' => 'provisioned',
        ]);

        WifiSession::whereKey($stale->id)->update([
            'created_at' => now()->subHours(30),
        ]);

        $count = app(WifiAccessService::class)->expireDueSessions(24);
        $this->assertSame(1, $count);
        $this->assertSame('expiring', $stale->fresh()->status);
    }

    public function test_admin_can_view_payments_sessions_and_disconnect_customer(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => 'Weekly',
            'price' => 300,
            'validity_minutes' => 10080,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $router = Router::create([
            'location_id' => $location->id,
            'connection_mode' => 'api',
            'vpn_status' => 'connected',
            'name' => 'Main GW',
            'host' => '10.99.0.5',
            'api_port' => 8728,
            'username' => 'devices_api',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
        ]);

        $payment = Payment::create([
            'public_id' => '66666666-6666-6666-6666-666666666666',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254700112233',
            'amount' => 300,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
            'mpesa_receipt_number' => 'ZZZ999AAA',
            'paid_at' => now(),
        ]);

        $session = WifiSession::create([
            'payment_id' => $payment->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'phone_number' => '254700112233',
            'router_ip' => '10.99.0.5',
            'hotspot_username' => 'mwactive999',
            'hotspot_password' => 'secret-pass',
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('300');

        $this->actingAs($admin)->get(route('admin.payments.index'))
            ->assertOk()
            ->assertSee('ZZZ999AAA');

        $this->actingAs($admin)->get(route('admin.sessions.index'))
            ->assertOk()
            ->assertSee('mwactive999');

        $this->mock(MikrotikService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('disconnectHotspotUser')->once()->andReturn(1);
            $mock->shouldReceive('removeHotspotUser')->once()->andReturn(1);
        });

        $this->actingAs($admin)
            ->post(route('admin.sessions.disconnect', $session))
            ->assertRedirect(route('admin.sessions.index'));

        $this->assertSame('expired', $session->fresh()->status);
    }

    public function test_health_check_command_updates_router_status(): void
    {
        $location = $this->createLocation();

        $pullRouter = Router::create([
            'location_id' => $location->id,
            'connection_mode' => 'pull',
            'vpn_status' => 'connected',
            'name' => 'Stale Pull',
            'host' => 'cgnat-pull',
            'api_port' => 8729,
            'username' => 'pull-agent',
            'password' => 'secret',
            'use_ssl' => true,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
            'last_connected_at' => now()->subMinutes(10),
        ]);

        $apiRouter = Router::create([
            'location_id' => $location->id,
            'connection_mode' => 'api',
            'vpn_status' => 'pending',
            'name' => 'Healthy API',
            'host' => '10.99.0.8',
            'api_port' => 8728,
            'username' => 'devices_api',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
        ]);

        $this->mock(RouterConnectionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('test')->once()->andReturn([
                'identity' => 'Healthy-RB951G',
                'model' => 'RB951G-2HnD',
                'version' => '7.16.1',
                'architecture' => 'mipsbe',
                'hotspot_servers' => [],
                'hotspot_user_profiles' => [],
                'walled_garden_configured' => true,
            ]);
        });

        $this->artisan('routers:check-health')->assertSuccessful();

        $this->assertSame('disconnected', $pullRouter->fresh()->vpn_status);
        $this->assertSame('connected', $apiRouter->fresh()->vpn_status);
        $this->assertSame('RB951G-2HnD', $apiRouter->fresh()->model);
    }

    public function test_admin_can_download_captive_portal_login_html(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();

        $router = Router::create([
            'location_id' => $location->id,
            'connection_mode' => 'pull',
            'vpn_status' => 'connected',
            'name' => 'RB951G Portal Test',
            'host' => 'cgnat-pull',
            'api_port' => 8729,
            'username' => 'pull-agent',
            'password' => 'secret',
            'use_ssl' => true,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
        ]);

        $response = $this->actingAs($admin)
            ->get(route('admin.routers.portal-html', $router));

        $response->assertOk();
        $response->assertHeader('Content-Disposition', 'attachment; filename="login.html"');
        $response->assertSee('link-login-only', false);
        $response->assertSee('name="mac"', false);
    }

    public function test_reconnect_requires_payment_details_and_matching_device_mac(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);

        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => '6 Hours',
            'price' => 20,
            'validity_minutes' => 360,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $router = Router::create([
            'location_id' => $location->id,
            'connection_mode' => 'pull',
            'vpn_status' => 'connected',
            'name' => 'Reconnect GW',
            'host' => 'cgnat-pull',
            'api_port' => 8729,
            'username' => 'pull-agent',
            'password' => 'secret',
            'use_ssl' => true,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
        ]);

        $payment = Payment::create([
            'public_id' => '77777777-7777-7777-7777-777777777777',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254702245943',
            'device_mac' => 'AA:BB:CC:11:22:33',
            'amount' => 20,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
            'mpesa_receipt_number' => 'ULN5G7T9YG',
            'paid_at' => now(),
        ]);

        $session = WifiSession::create([
            'payment_id' => $payment->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'phone_number' => '254702245943',
            'device_mac' => 'AA:BB:CC:11:22:33',
            'router_ip' => 'cgnat-pull',
            'hotspot_username' => 'mwrecon123',
            'hotspot_password' => 'recon-pass',
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addHours(5),
        ]);

        // Phone + matching MAC allows reconnect
        $this->postJson(route('payments.reconnect'), [
            'identifier' => '0702245943',
            'device_mac' => 'AA:BB:CC:11:22:33',
        ])->assertOk()
            ->assertJsonPath('status', 'found')
            ->assertJsonPath('wifi_session.username', 'mwrecon123');

        // Receipt + matching MAC allows reconnect
        $this->postJson(route('payments.reconnect'), [
            'identifier' => 'uln5g7t9yg',
            'device_mac' => 'aa:bb:cc:11:22:33',
        ])->assertOk()
            ->assertJsonPath('status', 'found')
            ->assertJsonPath('wifi_session.username', 'mwrecon123');

        // Incorrect identifier is rejected with a uniform 404
        $this->postJson(route('payments.reconnect'), [
            'identifier' => 'NOTTHERE',
            'device_mac' => 'AA:BB:CC:11:22:33',
        ])->assertNotFound();

        // A missing MAC is rejected with a uniform 404 (both phone and receipt)
        $this->postJson(route('payments.reconnect'), [
            'identifier' => '0702245943',
        ])->assertNotFound();

        $this->postJson(route('payments.reconnect'), [
            'identifier' => 'ULN5G7T9YG',
        ])->assertNotFound();

        // A different MAC is rejected with a uniform 404 (both phone and receipt)
        $this->postJson(route('payments.reconnect'), [
            'identifier' => '0702245943',
            'device_mac' => 'FF:EE:DD:00:00:01',
        ])->assertNotFound();

        $this->postJson(route('payments.reconnect'), [
            'identifier' => 'ULN5G7T9YG',
            'device_mac' => 'FF:EE:DD:00:00:01',
        ])->assertNotFound();

        // Phone and receipt lookups cannot retrieve credentials for an unbound session
        $session->update(['device_mac' => null]);
        $this->postJson(route('payments.reconnect'), [
            'identifier' => '0702245943',
            'device_mac' => 'AA:BB:CC:11:22:33',
        ])->assertNotFound();
        $session->update(['device_mac' => 'AA:BB:CC:11:22:33']);

        // Status endpoint does not expose credentials on active session without matching MAC
        $this->getJson(route('payments.status', ['publicId' => $payment->public_id]))
            ->assertOk()
            ->assertJsonPath('ready_to_connect', false)
            ->assertJsonMissingPath('wifi_session.password');

        $this->getJson(route('payments.status', [
            'publicId' => $payment->public_id,
            'device_mac' => 'FF:EE:DD:00:00:01',
        ]))
            ->assertOk()
            ->assertJsonPath('ready_to_connect', false)
            ->assertJsonMissingPath('wifi_session.password');

        $this->getJson(route('payments.status', [
            'publicId' => $payment->public_id,
            'device_mac' => 'AA:BB:CC:11:22:33',
        ]))
            ->assertOk()
            ->assertJsonPath('ready_to_connect', true)
            ->assertJsonPath('wifi_session.username', $session->hotspot_username);

        // Provisioned sessions also require the matching MAC before disclosing credentials
        $session->update(['status' => 'provisioned']);
        $this->getJson(route('payments.status', ['publicId' => $payment->public_id]))
            ->assertOk()
            ->assertJsonPath('ready_to_connect', false)
            ->assertJsonMissingPath('wifi_session.password');

        $this->getJson(route('payments.status', [
            'publicId' => $payment->public_id,
            'device_mac' => 'not-a-mac',
        ]))
            ->assertOk()
            ->assertJsonPath('ready_to_connect', false)
            ->assertJsonMissingPath('wifi_session.password');

        $this->getJson(route('payments.status', [
            'publicId' => $payment->public_id,
            'device_mac' => 'AA:BB:CC:11:22:33',
        ]))
            ->assertOk()
            ->assertJsonPath('ready_to_connect', true)
            ->assertJsonPath('wifi_session.username', $session->hotspot_username);

        // Expired session returns 404
        $session->update(['status' => 'expired', 'expires_at' => now()->subMinute()]);
        $this->postJson(route('payments.reconnect'), [
            'identifier' => 'ULN5G7T9YG',
            'device_mac' => 'AA:BB:CC:11:22:33',
        ])->assertNotFound();
    }

    public function test_package_validity_formats_human_readable_durations(): void
    {
        $this->assertSame('30 min', (new Package(['validity_minutes' => 30]))->formattedValidity());
        $this->assertSame('1 hr', (new Package(['validity_minutes' => 60]))->formattedValidity());
        $this->assertSame('1 hr 30 min', (new Package(['validity_minutes' => 90]))->formattedValidity());
        $this->assertSame('6 hrs', (new Package(['validity_minutes' => 360]))->formattedValidity());
        $this->assertSame('1 day', (new Package(['validity_minutes' => 1440]))->formattedValidity());
        $this->assertSame('3 days', (new Package(['validity_minutes' => 4320]))->formattedValidity());
        $this->assertSame('1 week', (new Package(['validity_minutes' => 10080]))->formattedValidity());
        $this->assertSame('2 weeks', (new Package(['validity_minutes' => 20160]))->formattedValidity());
        $this->assertSame('1 week 2 days', (new Package(['validity_minutes' => 12960]))->formattedValidity());
    }

    public function test_customer_portal_sanitizes_untrusted_hotspot_login_url_and_scopes_by_router(): void
    {
        $locationA = $this->createLocation();
        $locationB = Location::create([
            'name' => 'Westlands Hub',
            'code' => 'WST-02',
            'is_active' => true,
        ]);

        Package::create([
            'location_id' => $locationA->id,
            'name' => 'Kilimani Plan',
            'price' => 25,
            'validity_minutes' => 60,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        Package::create([
            'location_id' => $locationB->id,
            'name' => 'Westlands Plan',
            'price' => 30,
            'validity_minutes' => 60,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $router = Router::create([
            'location_id' => $locationA->id,
            'connection_mode' => 'pull',
            'vpn_status' => 'connected',
            'name' => 'Kilimani GW',
            'host' => 'cgnat-pull',
            'api_port' => 8729,
            'username' => 'pull-agent',
            'password' => 'secret',
            'use_ssl' => true,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
        ]);

        $response = $this->get(route('customer.portal', [
            'router' => $router->id,
            'link-login-only' => 'https://evil.example.com/phish',
        ]));

        $response->assertOk()
            ->assertSee('Kilimani Plan')
            ->assertDontSee('Westlands Plan')
            ->assertDontSee('evil.example.com');

        $trusted = $this->get(route('customer.portal', [
            'router' => $router->id,
            'link-login-only' => 'http://10.10.0.1/login',
        ]));

        $trusted->assertOk()
            ->assertSee('10.10.0.1');
    }

    public function test_stk_push_prevents_duplicate_pending_payment_and_active_device_charge(): void
    {
        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => '1 Hour Pass',
            'price' => 25,
            'validity_minutes' => 60,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        Payment::create([
            'public_id' => '88888888-8888-8888-8888-888888888888',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'amount' => 25,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'pending',
        ]);

        $this->postJson(route('payments.stk-push'), [
            'package_id' => $package->id,
            'phone_number' => '0712345678',
        ])->assertStatus(429);

        $paid = Payment::create([
            'public_id' => '99999999-9999-9999-9999-999999999999',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254700000001',
            'device_mac' => 'AA:BB:CC:DD:EE:01',
            'amount' => 25,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
        ]);

        WifiSession::create([
            'payment_id' => $paid->id,
            'package_id' => $package->id,
            'phone_number' => '254700000001',
            'device_mac' => 'AA:BB:CC:DD:EE:01',
            'hotspot_username' => 'mwactive001',
            'hotspot_password' => 'pass',
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addMinutes(30),
        ]);

        $this->postJson(route('payments.stk-push'), [
            'package_id' => $package->id,
            'phone_number' => '0700000001',
            'device_mac' => 'aa:bb:cc:dd:ee:01',
        ])->assertStatus(422);
    }

    public function test_verify_pending_payments_command_confirms_missed_callbacks(): void
    {
        Queue::fake();

        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => '1 Hour Pass',
            'price' => 25,
            'validity_minutes' => 60,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $payment = Payment::create([
            'public_id' => 'aaaaaaaa-aaaa-aaaa-aaaa-aaaaaaaaaaaa',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'amount' => 25,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'pending',
            'checkout_request_id' => 'ws_CO_missed_callback',
        ]);

        Payment::whereKey($payment->id)->update([
            'created_at' => now()->subMinutes(5),
        ]);

        $this->mock(DarajaService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('stkPushQuery')
                ->once()
                ->with('ws_CO_missed_callback')
                ->andReturn([
                    'ResponseCode' => '0',
                    'ResultCode' => '0',
                    'ResultDesc' => 'The service request is processed successfully.',
                ]);
        });

        $this->artisan('payments:verify-pending')->assertSuccessful();

        $this->assertSame('paid', $payment->fresh()->status);
        Queue::assertPushed(ProvisionWifiAccessJob::class, fn (ProvisionWifiAccessJob $job) => $job->paymentId === $payment->id);
    }

    public function test_admin_can_reset_device_mac_on_session(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => 'Weekly',
            'price' => 300,
            'validity_minutes' => 10080,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $router = Router::create([
            'location_id' => $location->id,
            'connection_mode' => 'api',
            'vpn_status' => 'connected',
            'name' => 'Main GW',
            'host' => '10.99.0.5',
            'api_port' => 8728,
            'username' => 'devices_api',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
        ]);

        $payment = Payment::create([
            'public_id' => 'bbbbbbbb-bbbb-bbbb-bbbb-bbbbbbbbbbbb',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254700112233',
            'device_mac' => 'AA:BB:CC:11:22:33',
            'amount' => 300,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
        ]);

        $session = WifiSession::create([
            'payment_id' => $payment->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'phone_number' => '254700112233',
            'device_mac' => 'AA:BB:CC:11:22:33',
            'router_ip' => '10.99.0.5',
            'hotspot_username' => 'mwresetmac1',
            'hotspot_password' => 'secret-pass',
            'status' => 'active',
            'started_at' => now(),
            'expires_at' => now()->addHour(),
        ]);

        $this->mock(MikrotikService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('clearHotspotUserMac')
                ->once()
                ->andReturn(true);
        });

        $this->actingAs($admin)
            ->post(route('admin.sessions.reset-mac', $session))
            ->assertRedirect(route('admin.sessions.index'));

        $this->assertNull($session->fresh()->device_mac);
        $this->assertFalse((bool) ($session->fresh()->metadata['mac_locked_on_router'] ?? true));
    }

    public function test_package_requires_whole_ksh_price_and_blocks_delete_with_history(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();

        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'location_id' => $location->id,
            'name' => 'Fractional Pass',
            'price' => '25.50',
            'validity_minutes' => 60,
            'download_speed' => 5,
            'upload_speed' => 2,
            'is_active' => '1',
        ])->assertSessionHasErrors('price');

        $package = Package::create([
            'location_id' => $location->id,
            'name' => '1 Hour Pass',
            'price' => 25,
            'validity_minutes' => 60,
            'download_speed' => 5,
            'upload_speed' => 2,
            'is_active' => true,
        ]);

        Payment::create([
            'public_id' => 'cccccccc-cccc-cccc-cccc-cccccccccccc',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'amount' => 25,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.packages.destroy', $package))
            ->assertRedirect(route('admin.packages.index'))
            ->assertSessionHas('error');

        $this->assertNotNull(Package::find($package->id));
    }

    public function test_prune_stale_records_command_cleans_abandoned_payments(): void
    {
        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => '1 Hour Pass',
            'price' => 25,
            'validity_minutes' => 60,
            'download_speed' => 5,
            'upload_speed' => 2,
            'is_active' => true,
        ]);

        $oldPending = Payment::create([
            'public_id' => 'dddddddd-dddd-dddd-dddd-dddddddddddd',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'amount' => 25,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'pending',
        ]);

        Payment::whereKey($oldPending->id)->update([
            'created_at' => now()->subHours(25),
        ]);

        $this->artisan('app:prune-stale')->assertSuccessful();

        $this->assertSame('failed', $oldPending->fresh()->status);
    }

    public function test_customer_portal_shows_connection_time_expired_notice_for_expired_device(): void
    {
        $location = $this->createLocation();
        $package = Package::create([
            'location_id' => $location->id,
            'name' => '1 Hour Pass',
            'price' => 25,
            'validity_minutes' => 60,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $payment = Payment::create([
            'public_id' => 'eeeeeeee-eeee-eeee-eeee-eeeeeeeeeeee',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'device_mac' => 'AA:BB:CC:99:88:77',
            'amount' => 25,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
        ]);

        $session = WifiSession::create([
            'payment_id' => $payment->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'device_mac' => 'AA:BB:CC:99:88:77',
            'hotspot_username' => 'mwexpirednotice',
            'hotspot_password' => 'pass',
            'status' => 'expired',
            'started_at' => now()->subHours(2),
            'expires_at' => now()->subHour(),
        ]);

        $this->get(route('customer.portal', ['mac' => 'aa:bb:cc:99:88:77']))
            ->assertOk()
            ->assertSee('id="expiredNoticeBanner"', false)
            ->assertSee('Connection time expired.');

        $session->update([
            'status' => 'active',
            'expires_at' => now()->addHour(),
        ]);

        $this->get(route('customer.portal', ['mac' => 'aa:bb:cc:99:88:77']))
            ->assertOk()
            ->assertDontSee('id="expiredNoticeBanner"', false);
    }
}

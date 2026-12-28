<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Location;
use App\Models\Package;
use App\Models\Payment;
use App\Models\Router;
use App\Models\RouterOnboardingToken;
use App\Models\User;
use App\Models\WifiSession;
use App\Services\Mikrotik\MikrotikService;
use App\Services\Mikrotik\RouterConnectionService;
use App\Services\Mikrotik\WifiAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class RouterOnboardingTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::factory()->create([
            'is_admin' => true,
        ]);
    }

    private function createLocation(): Location
    {
        return Location::create([
            'name' => 'Westlands Hub',
            'code' => 'WST-01',
            'is_active' => true,
        ]);
    }

    public function test_creating_a_router_generates_webhook_secret_and_redirects_to_onboarding(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();

        $response = $this->actingAs($admin)->post(route('admin.routers.store'), [
            'location_id' => $location->id,
            'name' => 'Westlands Core RB4011',
            'host' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'mywifi',
            'password' => 'super-secret',
            'use_ssl' => '0',
            'is_active' => '1',
            'hotspot_server' => 'hotspot1',
            'hotspot_interface' => 'bridge',
        ]);

        $router = Router::firstOrFail();

        $response->assertRedirect(route('admin.routers.show', $router));
        $this->assertSame('pending', $router->onboarding_status);
        $this->assertNotEmpty($router->webhook_secret);
    }

    public function test_admin_can_view_router_onboarding_page_with_setup_script(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();

        $router = Router::create([
            'location_id' => $location->id,
            'name' => 'Kilimani AP',
            'host' => '10.10.0.1',
            'api_port' => 8729,
            'username' => 'mywifi',
            'password' => 'secret',
            'use_ssl' => true,
            'is_active' => true,
            'webhook_secret' => 'router-secret-123',
            'onboarding_status' => 'pending',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.routers.show', $router));

        $response->assertOk();
        $response->assertSee('/interface wireguard add');
        $response->assertSee('/ip service set api-ssl port=8729 certificate=mywifi-api-ssl address=10.99.0.1/32 disabled=no');
        $response->assertSee('/ip hotspot walled-garden add');
        $response->assertSee(route('mikrotik.hotspot.login'));
    }

    public function test_admin_can_test_router_connection_and_record_diagnostics(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();

        $router = Router::create([
            'location_id' => $location->id,
            'name' => 'CBD Router',
            'host' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'mywifi',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'onboarding_status' => 'pending',
        ]);

        $this->mock(RouterConnectionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('test')
                ->once()
                ->andReturn([
                    'identity' => 'CBD-MikroTik',
                    'model' => 'RB4011iGS+',
                    'version' => '7.16.1',
                    'architecture' => 'arm',
                    'hotspot_servers' => [
                        ['name' => 'hotspot1', 'interface' => 'bridge', 'profile' => 'hsprof1', 'disabled' => false],
                    ],
                    'hotspot_user_profiles' => [
                        ['name' => 'default', 'rate_limit' => 'unlimited', 'shared_users' => '1'],
                    ],
                    'walled_garden_configured' => false,
                ]);
        });

        $response = $this->actingAs($admin)
            ->from(route('admin.routers.show', $router))
            ->post(route('admin.routers.test-connection', $router));

        $response->assertRedirect(route('admin.routers.show', $router));
        $response->assertSessionHas('success');

        $router->refresh();
        $this->assertSame('CBD-MikroTik', $router->identity);
        $this->assertSame('RB4011iGS+', $router->model);
        $this->assertSame('7.16.1', $router->routeros_version);
        $this->assertSame('arm', $router->architecture);
        $this->assertSame('connected', $router->vpn_status);
        $this->assertSame('connected', $router->onboarding_status);
        $this->assertNotNull($router->last_connected_at);
        $this->assertNull($router->last_connection_error);
    }

    public function test_failed_connection_test_records_error(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();

        $router = Router::create([
            'location_id' => $location->id,
            'name' => 'Unreachable Router',
            'host' => '192.0.2.10',
            'api_port' => 8728,
            'username' => 'mywifi',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'onboarding_status' => 'pending',
        ]);

        $this->mock(RouterConnectionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('test')
                ->once()
                ->andThrow(new RuntimeException('Connection timed out'));
        });

        $response = $this->actingAs($admin)
            ->from(route('admin.routers.show', $router))
            ->post(route('admin.routers.test-connection', $router));

        $response->assertRedirect(route('admin.routers.show', $router));
        $response->assertSessionHas('error');

        $router->refresh();
        $this->assertSame('pending', $router->onboarding_status);
        $this->assertNotNull($router->last_connection_error);
    }

    public function test_admin_can_provision_router_and_sync_location_packages(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();

        $package = Package::create([
            'location_id' => $location->id,
            'name' => '1 Hour Unlimited',
            'price' => 20,
            'validity_minutes' => 60,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $router = Router::create([
            'location_id' => $location->id,
            'name' => 'Westlands Router',
            'host' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'mywifi',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'webhook_secret' => 'router-secret-abc',
            'onboarding_status' => 'connected',
        ]);

        $this->mock(RouterConnectionService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('test')
                ->once()
                ->andReturn([
                    'identity' => 'Westlands-GW',
                    'model' => 'hEX S',
                    'version' => '7.15',
                    'architecture' => 'mmips',
                    'hotspot_servers' => [
                        ['name' => 'hotspot1', 'interface' => 'ether2', 'disabled' => false],
                    ],
                    'walled_garden_configured' => true,
                ]);
        });

        $this->mock(MikrotikService::class, function (MockInterface $mock) use ($package): void {
            $mock->shouldReceive('ensureWalledGardenHost')
                ->once()
                ->andReturn(true);

            $mock->shouldReceive('ensurePackageProfile')
                ->once()
                ->withArgs(function (Router $r, Package $p, ?string $script) use ($package): bool {
                    return $p->id === $package->id && is_string($script) && str_contains($script, 'router-secret-abc');
                })
                ->andReturn('mywifi-package-'.$package->id);
        });

        $response = $this->actingAs($admin)
            ->post(route('admin.routers.provision', $router));

        $response->assertRedirect(route('admin.routers.show', $router));
        $response->assertSessionHas('success');

        $router->refresh();
        $this->assertSame('onboarded', $router->onboarding_status);
        $this->assertNotNull($router->onboarded_at);
        $this->assertSame('hotspot1', $router->hotspot_server);
        $this->assertSame('ether2', $router->hotspot_interface);
    }

    public function test_admin_can_regenerate_webhook_secret(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();

        $router = Router::create([
            'location_id' => $location->id,
            'name' => 'Test Router',
            'host' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'mywifi',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'webhook_secret' => 'old-secret',
            'onboarding_status' => 'onboarded',
        ]);

        $response = $this->actingAs($admin)
            ->post(route('admin.routers.regenerate-secret', $router));

        $response->assertRedirect(route('admin.routers.show', $router));
        $router->refresh();
        $this->assertNotSame('old-secret', $router->webhook_secret);
        $this->assertNotEmpty($router->webhook_secret);
    }

    public function test_hotspot_login_webhook_accepts_per_router_secret(): void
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
            'name' => 'Webhook Router',
            'host' => '192.168.88.1',
            'api_port' => 8728,
            'username' => 'mywifi',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'webhook_secret' => 'per-router-secret-xyz',
            'onboarding_status' => 'onboarded',
        ]);

        $payment = Payment::create([
            'public_id' => '11111111-1111-1111-1111-111111111111',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'amount' => 10,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
        ]);

        $session = WifiSession::create([
            'payment_id' => $payment->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'router_ip' => '192.168.88.1',
            'hotspot_username' => 'mwtestuser123',
            'hotspot_password' => 'secret-pass',
            'status' => 'provisioned',
        ]);

        $this->mock(WifiAccessService::class, function (MockInterface $mock) use ($session): void {
            $mock->shouldReceive('activateOnFirstLogin')
                ->once()
                ->andReturn($session);
        });

        $unauthorized = $this->postJson(route('mikrotik.hotspot.login'), [
            'router_id' => $router->id,
            'username' => 'mwtestuser123',
        ], ['X-Router-Secret' => 'wrong-secret']);

        $unauthorized->assertUnauthorized();

        $authorized = $this->postJson(route('mikrotik.hotspot.login'), [
            'router_id' => $router->id,
            'username' => 'mwtestuser123',
        ], ['X-Router-Secret' => 'per-router-secret-xyz']);

        $authorized->assertOk()
            ->assertJsonPath('message', 'Wi-Fi session activated.');
    }

    public function test_quick_onboard_generates_one_line_command_and_bootstrap_script(): void
    {
        $admin = $this->createAdmin();
        $location = $this->createLocation();

        $response = $this->actingAs($admin)->post(route('admin.routers.quick-onboard'), [
            'location_id' => $location->id,
            'router_name' => 'Starlink Kisumu GW',
        ]);

        $response->assertRedirect(route('admin.routers.index'));
        $response->assertSessionHas('quick_onboard_command');

        $token = RouterOnboardingToken::firstOrFail();

        $bootstrap = $this->get(route('mikrotik.bootstrap', ['token' => $token->token]));
        $bootstrap->assertOk();
        $bootstrap->assertSee('/system scheduler add name="mywifi-sync" interval=10s', false);
        $bootstrap->assertSee(route('mikrotik.onboard', ['token' => $token->token]), false);
    }

    public function test_cgnat_router_can_auto_onboard_and_pull_sync_sessions(): void
    {
        $location = $this->createLocation();

        $package = Package::create([
            'location_id' => $location->id,
            'name' => '2 Hours Fast',
            'price' => 30,
            'validity_minutes' => 120,
            'download_speed' => 15,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $token = RouterOnboardingToken::create([
            'location_id' => $location->id,
            'router_name' => null,
            'token' => 'cgnat-token-123',
            'webhook_secret' => 'cgnat-secret-456',
            'expires_at' => now()->addHour(),
        ]);

        $onboard = $this->postJson(route('mikrotik.onboard', ['token' => $token->token]), [
            'identity' => 'Runda-Starlink-RB5009',
            'model' => 'RB5009UG+S+',
            'routeros_version' => '7.16',
            'architecture' => 'arm64',
            'hotspot_server' => 'hotspot1',
            'hotspot_interface' => 'bridge',
        ], ['X-Router-Secret' => 'cgnat-secret-456']);

        $onboard->assertOk()->assertJsonPath('status', null);
        $router = Router::firstOrFail();
        $this->assertSame('pull', $router->connection_mode);
        $this->assertSame('Runda-Starlink-RB5009', $router->name);
        $this->assertSame('onboarded', $router->onboarding_status);

        $payment = Payment::create([
            'public_id' => '22222222-2222-2222-2222-222222222222',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'amount' => 30,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'paid',
        ]);

        $session = WifiSession::create([
            'payment_id' => $payment->id,
            'router_id' => $router->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'router_ip' => 'cgnat-pull',
            'hotspot_username' => 'mwcgnatuser1',
            'hotspot_password' => 'pass12345',
            'status' => 'provisioning',
        ]);

        $syncResponse = $this->get(route('mikrotik.sync', ['token' => $token->token]), [
            'X-Router-Secret' => 'cgnat-secret-456',
        ]);

        $syncResponse->assertOk();
        $syncResponse->assertSee('mywifi-package-'.$package->id, false);
        $syncResponse->assertSee('session-timeout=02:00:00', false);
        $syncResponse->assertSee(route('mikrotik.portal-html', ['token' => $token->token]), false);
        $syncResponse->assertSee('/ip hotspot user add name="mwcgnatuser1"', false);
        $syncResponse->assertSee('limit-uptime=02:00:00', false);

        $portalHtmlResponse = $this->get(route('mikrotik.portal-html', ['token' => $token->token]), [
            'X-Router-Secret' => 'cgnat-secret-456',
        ]);
        $portalHtmlResponse->assertOk();
        $portalHtmlResponse->assertSee('error=$(error-esc)', false);

        $session->refresh();
        $this->assertSame('provisioned', $session->status);

        // Pull-mode on-login webhook activates session and records MAC
        $this->postJson(route('mikrotik.hotspot.login'), [
            'router_id' => $router->id,
            'username' => 'mwcgnatuser1',
            'mac_address' => 'aa:bb:cc:11:22:99',
        ], ['X-Router-Secret' => 'cgnat-secret-456'])
            ->assertOk()
            ->assertJsonPath('status', 'active');

        $session->refresh();
        $this->assertSame('active', $session->status);
        $this->assertSame('AA:BB:CC:11:22:99', $session->device_mac);
        $this->assertNotNull($session->expires_at);

        // Next pull sync locks the learned MAC address on the router
        $macBindSync = $this->get(route('mikrotik.sync', ['token' => $token->token]), [
            'X-Router-Secret' => 'cgnat-secret-456',
        ]);
        $macBindSync->assertOk();
        $macBindSync->assertSee('/ip hotspot user set [find name="mwcgnatuser1"] mac-address=AA:BB:CC:11:22:99', false);
        $this->assertTrue((bool) ($session->fresh()->metadata['mac_locked_on_router'] ?? false));

        // Simulate expiry in pull mode
        $session->update([
            'status' => 'active',
            'expires_at' => now()->subMinute(),
        ]);

        $expiredCount = app(WifiAccessService::class)->expireDueSessions();
        $this->assertSame(1, $expiredCount);
        $this->assertSame('expiring', $session->fresh()->status);

        $expireSync = $this->get(route('mikrotik.sync', ['token' => $token->token]), [
            'X-Router-Secret' => 'cgnat-secret-456',
        ]);

        $expireSync->assertOk();
        $expireSync->assertSee('/ip hotspot active remove [find user="mwcgnatuser1"]', false);
        $expireSync->assertSee('/ip hotspot user remove [find name="mwcgnatuser1"]', false);
        $this->assertSame('expired', $session->fresh()->status);
    }

    public function test_mpesa_callback_provisions_wifi_session_and_exposes_credentials_in_status(): void
    {
        $location = $this->createLocation();

        $package = Package::create([
            'location_id' => $location->id,
            'name' => 'Nairobi Daily',
            'price' => 50,
            'validity_minutes' => 1440,
            'download_speed' => 10,
            'upload_speed' => 5,
            'is_active' => true,
        ]);

        $router = Router::create([
            'location_id' => $location->id,
            'connection_mode' => 'api',
            'vpn_status' => 'connected',
            'name' => 'Nairobi Main Router',
            'host' => '10.99.0.2',
            'api_port' => 8728,
            'username' => 'devices_api',
            'password' => 'secret',
            'use_ssl' => false,
            'is_active' => true,
            'onboarding_status' => 'onboarded',
        ]);

        $payment = Payment::create([
            'public_id' => '33333333-3333-3333-3333-333333333333',
            'location_id' => $location->id,
            'package_id' => $package->id,
            'phone_number' => '254712345678',
            'device_mac' => 'AA:BB:CC:DD:EE:FF',
            'amount' => 50,
            'currency' => 'KES',
            'provider' => 'mpesa',
            'status' => 'pending',
            'checkout_request_id' => 'ws_CO_123456789',
        ]);

        $this->mock(MikrotikService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('createHotspotUser')
                ->once()
                ->andReturn(['.id' => '*1A']);
        });

        $callback = $this->postJson(route('mpesa.callback'), [
            'Body' => [
                'stkCallback' => [
                    'CheckoutRequestID' => 'ws_CO_123456789',
                    'ResultCode' => 0,
                    'ResultDesc' => 'The service request is processed successfully.',
                    'CallbackMetadata' => [
                        'Item' => [
                            ['Name' => 'Amount', 'Value' => 50],
                            ['Name' => 'MpesaReceiptNumber', 'Value' => 'QWE123RTY'],
                            ['Name' => 'PhoneNumber', 'Value' => 254712345678],
                        ],
                    ],
                ],
            ],
        ]);

        $callback->assertOk();

        $session = WifiSession::where('payment_id', $payment->id)->firstOrFail();
        $this->assertSame('provisioned', $session->status);
        $this->assertSame($router->id, $session->router_id);

        $status = $this->getJson(route('payments.status', ['publicId' => $payment->public_id]));
        $status->assertOk()
            ->assertJsonPath('status', 'paid')
            ->assertJsonPath('ready_to_connect', false)
            ->assertJsonMissingPath('wifi_session.password');

        $this->getJson(route('payments.status', [
            'publicId' => $payment->public_id,
            'device_mac' => 'AA:BB:CC:DD:EE:FF',
        ]))->assertOk()
            ->assertJsonPath('ready_to_connect', true)
            ->assertJsonPath('wifi_session.username', $session->hotspot_username);
    }
}

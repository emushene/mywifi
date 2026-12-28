<?php

namespace App\Services\Mikrotik;

use App\Models\Package;
use App\Models\Router;
use Illuminate\Support\Str;

class RouterOnboardingService
{
    public function __construct(
        private MikrotikService $mikrotik,
        private RouterConnectionService $connectionService
    ) {}

    /**
     * Ensure the router has a dedicated webhook secret.
     */
    public function ensureWebhookSecret(Router $router): string
    {
        if (filled($router->webhook_secret)) {
            return (string) $router->webhook_secret;
        }

        $secret = Str::random(40);

        $router->update([
            'webhook_secret' => $secret,
        ]);

        return $secret;
    }

    /**
     * Resolve the public hostname of this MyWiFi application.
     */
    public function appHost(): string
    {
        $host = parse_url(
            (string) config('app.url'),
            PHP_URL_HOST
        );

        return $host ?: 'mywifi.local';
    }

    /**
     * Build the RouterOS HotSpot profile on-login script
     * that notifies MyWiFi after successful authentication.
     *
     * Uses the built-in RouterOS HotSpot login event
     * variable $"mac-address" instead of querying the
     * active HotSpot table.
     */
    public function buildOnLoginScript(Router $router): string
    {
        $secret = $this->ensureWebhookSecret($router);
        $webhookUrl = route('mikrotik.hotspot.login');
        $routerId = $router->id;

        return sprintf(
            ':local mac $"mac-address"; :local payload ("{\"router_id\":%d,\"username\":\"".$user."\",\"mac_address\":\"".$mac."\"}"); /tool fetch url="%s" http-method=post http-header-field="Content-Type: application/json,X-Router-Secret: %s" http-data=$payload keep-result=no',
            $routerId,
            $webhookUrl,
            $secret
        );
    }

    /**
     * Generate a pasteable RouterOS CLI script for WireGuard VPN,
     * dedicated API user, VPN-only API access, and HotSpot walled garden.
     */
    public function generateSetupScript(Router $router): string
    {
        $serviceName = $router->use_ssl ? 'api-ssl' : 'api';
        $appHost = $this->appHost();

        $wgIface = (string) config(
            'services.wireguard.interface',
            'wg-devices'
        );

        $wgPort = (int) config(
            'services.wireguard.listen_port',
            51820
        );

        $serverPubKey = (string) (
            config('services.wireguard.server_public_key')
            ?: 'YOUR_SERVER_WG_PUBLIC_KEY'
        );

        $serverEndpoint = (string) (
            config('services.wireguard.server_endpoint')
            ?: $appHost
        );

        $serverTunnelIp = (string) config(
            'services.wireguard.server_tunnel_ip',
            '10.99.0.1'
        );

        $tunnelSubnet = (string) config(
            'services.wireguard.tunnel_subnet',
            '10.99.0.0/24'
        );

        $lines = [
            '# 1. Configure WireGuard VPN tunnel to Devices cloud server (RouterOS v7+)',
            "/interface wireguard add name=\"{$wgIface}\" listen-port={$wgPort}",
            "/ip address add address=\"{$router->host}/24\" interface=\"{$wgIface}\"",
            "/interface wireguard peers add interface=\"{$wgIface}\" public-key=\"{$serverPubKey}\" endpoint-address=\"{$serverEndpoint}\" endpoint-port={$wgPort} allowed-address=\"{$tunnelSubnet}\" persistent-keepalive=25s",
            '',
            '# 2. Create dedicated Devices API user (do not use main admin account)',
            '/user group add name="devices-api" policy=read,write,api,test,policy',
            "/user add name=\"{$router->username}\" password=\"YOUR_ROUTER_PASSWORD\" group=\"devices-api\"",
            '',
        ];

        if ($router->use_ssl) {
            $lines[] = '# 3. Enable Secure RouterOS API restricted strictly to the VPN tunnel IP';
            $lines[] = '/certificate add name=mywifi-api-ssl common-name=mywifi-api days-valid=3650 key-usage=tls-server';
            $lines[] = '/certificate sign mywifi-api-ssl';

            $lines[] = "/ip service set {$serviceName} port={$router->api_port} certificate=mywifi-api-ssl address={$serverTunnelIp}/32 disabled=no";
        } else {
            $lines[] = '# 3. Enable RouterOS API restricted strictly to the VPN tunnel IP';

            $lines[] = "/ip service set {$serviceName} port={$router->api_port} address={$serverTunnelIp}/32 disabled=no";
        }

        $lines[] = '';
        $lines[] = '# 4. Allow customers to open the Devices portal before HotSpot login';

        $lines[] = ":if ([:len [/ip hotspot walled-garden find dst-host=\"{$appHost}\"]] = 0) do={ /ip hotspot walled-garden add dst-host=\"{$appHost}\" action=allow comment=\"Devices Portal\" }";

        return implode("\n", $lines);
    }

    /**
     * Run full router provisioning:
     * verify connection, configure walled garden,
     * and sync all active location packages as HotSpot user profiles.
     *
     * @return array{
     *     diagnostics: array<string, mixed>,
     *     walled_garden_added: bool,
     *     synced_packages: int
     * }
     */
    public function provision(Router $router): array
    {
        $diagnostics = $this->connectionService->test($router);

        $walledGardenAdded = $this->mikrotik->ensureWalledGardenHost(
            $router,
            $this->appHost()
        );

        $packages = Package::where(
            'location_id',
            $router->location_id
        )
            ->where('is_active', true)
            ->get();

        $onLoginScript = $this->buildOnLoginScript($router);

        foreach ($packages as $package) {
            $this->mikrotik->ensurePackageProfile(
                $router,
                $package,
                $onLoginScript
            );
        }

        $firstServer = $diagnostics['hotspot_servers'][0] ?? null;

        $router->update([
            'identity' => $diagnostics['identity'],
            'model' => $diagnostics['model'],
            'routeros_version' => $diagnostics['version'],
            'architecture' => $diagnostics['architecture'],
            'hotspot_server' => $router->hotspot_server
                ?: ($firstServer['name'] ?? null),
            'hotspot_interface' => $router->hotspot_interface
                ?: ($firstServer['interface'] ?? null),
            'onboarding_status' => 'onboarded',
            'vpn_status' => 'connected',
            'vpn_last_handshake_at' => now(),
            'onboarded_at' => now(),
            'last_connected_at' => now(),
            'last_connection_error' => null,
        ]);

        return [
            'diagnostics' => $diagnostics,
            'walled_garden_added' => $walledGardenAdded,
            'synced_packages' => $packages->count(),
        ];
    }
}

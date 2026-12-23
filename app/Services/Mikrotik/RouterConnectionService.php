<?php

namespace App\Services\Mikrotik;

use App\Models\Router;

class RouterConnectionService
{
    public function __construct(
        private MikrotikService $mikrotik
    ) {}

    /**
     * Test RouterOS API connectivity over VPN/API and inspect existing HotSpot configuration (read-only).
     *
     * @return array{
     *     identity: string,
     *     model: string,
     *     version: string,
     *     architecture: string,
     *     hotspot_servers: array<int, array{name: string, interface: string, profile: string, disabled: bool}>,
     *     hotspot_user_profiles: array<int, array{name: string, rate_limit: string, shared_users: string}>,
     *     walled_garden_configured: bool
     * }
     */
    public function test(Router $router): array
    {
        $client = $this->mikrotik->connect($router, true);

        $identity = $client
            ->query('/system/identity/print')
            ->read();

        $resource = $client
            ->query('/system/resource/print')
            ->read();

        $hotspotServersRaw = $client
            ->query('/ip/hotspot/print')
            ->read();

        $userProfilesRaw = $client
            ->query('/ip/hotspot/user/profile/print')
            ->read();

        $walledGardenRaw = $client
            ->query('/ip/hotspot/walled-garden/print')
            ->read();

        $identityRow = $identity[0] ?? [];
        $resourceRow = $resource[0] ?? [];

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST) ?: '';

        $walledGardenConfigured = false;
        if ($appHost !== '') {
            foreach ($walledGardenRaw as $entry) {
                if (($entry['dst-host'] ?? '') === $appHost && ($entry['disabled'] ?? 'false') !== 'true') {
                    $walledGardenConfigured = true;
                    break;
                }
            }
        }

        $hotspotServers = [];
        foreach ($hotspotServersRaw as $server) {
            $hotspotServers[] = [
                'name' => (string) ($server['name'] ?? 'unknown'),
                'interface' => (string) ($server['interface'] ?? 'unknown'),
                'profile' => (string) ($server['profile'] ?? 'default'),
                'disabled' => ($server['disabled'] ?? 'false') === 'true',
            ];
        }

        $hotspotUserProfiles = [];
        foreach ($userProfilesRaw as $profile) {
            $hotspotUserProfiles[] = [
                'name' => (string) ($profile['name'] ?? 'unknown'),
                'rate_limit' => (string) ($profile['rate-limit'] ?? 'unlimited'),
                'shared_users' => (string) ($profile['shared-users'] ?? '1'),
            ];
        }

        return [
            'identity' => (string) ($identityRow['name'] ?? 'Unknown'),
            'model' => (string) ($resourceRow['board-name'] ?? 'Unknown'),
            'version' => (string) ($resourceRow['version'] ?? 'Unknown'),
            'architecture' => (string) ($resourceRow['architecture-name'] ?? 'Unknown'),
            'hotspot_servers' => $hotspotServers,
            'hotspot_user_profiles' => $hotspotUserProfiles,
            'walled_garden_configured' => $walledGardenConfigured,
        ];
    }
}

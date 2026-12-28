<?php

namespace App\Services\Mikrotik;

use App\Models\Package;
use App\Models\Router;
use App\Models\RouterConfigProfile;
use Throwable;

class RouterProvisioningService
{
    public function __construct(
        private MikrotikService $mikrotik,
        private RouterOnboardingService $onboarding
    ) {}

    /**
     * Ensure a router has an editable configuration profile.
     */
    public function ensureProfile(Router $router): RouterConfigProfile
    {
        $portalUrl = route('customer.portal');

        return $router->configProfile()->firstOrCreate(
            ['router_id' => $router->id],
            [
                'wan_interface' => 'ether1',
                'lan_interface' => $router->hotspot_interface ?: 'bridge',
                'lan_cidr' => '10.10.0.1/24',
                'dhcp_pool_range' => '10.10.0.10-10.10.0.254',
                'hotspot_ssid' => $router->name.' Wi-Fi',
                'dns_name' => 'wifi.mywifi.local',
                'portal_url' => $portalUrl,
                'unactivated_expiry_hours' => 24,
                'last_apply_status' => 'pending',
            ]
        );
    }

    /**
     * Build the deterministic desired configuration snapshot for a router.
     *
     * @return array<string, mixed>
     */
    public function buildDesiredSnapshot(Router $router): array
    {
        $profile = $this->ensureProfile($router);

        $packages = Package::where('location_id', $router->location_id)
            ->where('is_active', true)
            ->orderBy('id')
            ->get()
            ->map(fn (Package $package): array => [
                'id' => $package->id,
                'name' => 'mywifi-package-'.$package->id,
                'rate_limit' => $package->upload_speed.'M/'.$package->download_speed.'M',
                'validity_minutes' => $package->validity_minutes,
                'session_timeout' => $this->mikrotik->formatRouterOsDuration($package->validity_minutes),
            ])
            ->values()
            ->all();

        return [
            'wan_interface' => $profile->wan_interface,
            'lan_interface' => $profile->lan_interface,
            'lan_cidr' => $profile->lan_cidr,
            'dhcp_pool_range' => $profile->dhcp_pool_range,
            'dns_name' => $profile->dns_name,
            'portal_url' => $profile->portal_url ?: route('customer.portal'),
            'app_host' => $this->onboarding->appHost(),
            'portal_html_hash' => hash('sha256', $this->generateCaptivePortalHtml($router)),
            'packages' => $packages,
        ];
    }

    /**
     * Compute the SHA-256 hash of the router's desired configuration state.
     */
    public function computeDesiredHash(Router $router): string
    {
        $snapshot = $this->buildDesiredSnapshot($router);

        return hash('sha256', (string) json_encode($snapshot));
    }

    /**
     * Generate an idempotent MikroTik HotSpot login.html redirect template
     * that forwards captive-portal clients to the central MyWiFi portal.
     */
    public function generateCaptivePortalHtml(Router $router): string
    {
        $profile = $this->ensureProfile($router);
        $portalUrl = htmlspecialchars($profile->portal_url ?: route('customer.portal'), ENT_QUOTES, 'UTF-8');

        return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Redirecting to Wi-Fi Portal...</title>
    <meta http-equiv="refresh" content="0; url={$portalUrl}?router={$router->id}&amp;mac=\$(mac)&amp;ip=\$(ip)&amp;error=\$(error-esc)&amp;link-login-only=\$(link-login-only-esc)&amp;link-orig=\$(link-orig-esc)">
</head>
<body style="font-family: sans-serif; text-align: center; padding: 3rem;">
    <p>Redirecting to the MyWiFi payment portal...</p>
    <form id="redirectForm" action="{$portalUrl}" method="get">
        <input type="hidden" name="router" value="{$router->id}">
        <input type="hidden" name="mac" value="\$(mac)">
        <input type="hidden" name="ip" value="\$(ip)">
        <input type="hidden" name="error" value="\$(error)">
        <input type="hidden" name="link-login-only" value="\$(link-login-only)">
        <input type="hidden" name="link-orig" value="\$(link-orig)">
        <noscript><button type="submit">Continue to Wi-Fi Portal</button></noscript>
    </form>
    <script>document.getElementById('redirectForm').submit();</script>
</body>
</html>
HTML;
    }

    /**
     * Generate a non-destructive RouterOS CLI script for LAN/DHCP/NAT/HotSpot setup.
     */
    public function generateNetworkConfigScript(Router $router): string
    {
        $profile = $this->ensureProfile($router);
        $appHost = $this->onboarding->appHost();
        $networkIp = explode('/', $profile->lan_cidr)[0] ?? '10.10.0.1';
        $subnetPrefix = implode('.', array_slice(explode('.', $networkIp), 0, 3)).'.0/24';

        $lines = [
            "# MyWiFi Network & HotSpot Profile for {$router->name}",
            '# Review existing /ip hotspot and /ip address before applying on production routers.',
            '',
            '# 1. LAN IP & DHCP Pool (skip if already configured on this interface)',
            ":if ([:len [/ip address find interface=\"{$profile->lan_interface}\" address=\"{$profile->lan_cidr}\"]] = 0) do={ /ip address add address=\"{$profile->lan_cidr}\" interface=\"{$profile->lan_interface}\" comment=\"MyWiFi HotSpot LAN\" }",
            ":if ([:len [/ip pool find name=\"mywifi-pool\"]] = 0) do={ /ip pool add name=\"mywifi-pool\" ranges=\"{$profile->dhcp_pool_range}\" }",
            ":if ([:len [/ip dhcp-server find interface=\"{$profile->lan_interface}\"]] = 0) do={ /ip dhcp-server add name=\"mywifi-dhcp\" interface=\"{$profile->lan_interface}\" address-pool=\"mywifi-pool\" disabled=no }",
            ":if ([:len [/ip dhcp-server network find address=\"{$subnetPrefix}\"]] = 0) do={ /ip dhcp-server network add address=\"{$subnetPrefix}\" gateway=\"{$networkIp}\" dns-server=\"{$networkIp},8.8.8.8\" comment=\"MyWiFi HotSpot Network\" }",
            '',
            '# 2. NAT Masquerade on WAN interface',
            ":if ([:len [/ip firewall nat find chain=\"srcnat\" out-interface=\"{$profile->wan_interface}\" action=\"masquerade\"]] = 0) do={ /ip firewall nat add chain=srcnat out-interface=\"{$profile->wan_interface}\" action=masquerade comment=\"MyWiFi WAN NAT\" }",
            '',
            '# 3. HotSpot walled-garden entries (MyWiFi portal)',
            ":if ([:len [/ip hotspot walled-garden find dst-host=\"{$appHost}\"]] = 0) do={ /ip hotspot walled-garden add dst-host=\"{$appHost}\" action=allow comment=\"MyWiFi Portal\" }",
        ];

        return implode("\n", $lines);
    }

    /**
     * Apply the router's desired HotSpot & package configuration and record sync state.
     *
     * @return array{
     *     desired_hash: string,
     *     applied_hash: string,
     *     synced_packages: int,
     *     walled_garden_added: bool
     * }
     */
    public function applyProfile(Router $router): array
    {
        $profile = $this->ensureProfile($router);
        $desiredHash = $this->computeDesiredHash($router);

        $profile->update([
            'desired_config_hash' => $desiredHash,
        ]);

        try {
            $summary = $this->onboarding->provision($router);

            $profile->update([
                'applied_config_hash' => $desiredHash,
                'last_apply_status' => 'synced',
                'last_applied_at' => now(),
                'last_apply_error' => null,
            ]);

            return [
                'desired_hash' => $desiredHash,
                'applied_hash' => $desiredHash,
                'synced_packages' => $summary['synced_packages'],
                'walled_garden_added' => $summary['walled_garden_added'],
            ];
        } catch (Throwable $exception) {
            $profile->update([
                'last_apply_status' => 'failed',
                'last_apply_error' => $exception->getMessage(),
            ]);

            throw $exception;
        }
    }
}

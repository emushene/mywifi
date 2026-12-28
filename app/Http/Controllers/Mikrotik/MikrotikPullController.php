<?php

namespace App\Http\Controllers\Mikrotik;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Router;
use App\Models\RouterOnboardingToken;
use App\Models\WifiSession;
use App\Services\Mikrotik\MikrotikService;
use App\Services\Mikrotik\RouterOnboardingService;
use App\Services\Mikrotik\RouterProvisioningService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MikrotikPullController extends Controller
{
    public function bootstrap(
        Request $request,
        string $token,
        RouterOnboardingService $onboarding
    ): Response {
        $record = RouterOnboardingToken::where('token', $token)->first();

        if (! $record || ! $record->isValid()) {
            return response(
                "# MyWiFi onboarding token is invalid or expired.\n",
                410,
                ['Content-Type' => 'text/plain; charset=utf-8']
            );
        }

        $appHost = $request->getHost() ?: $onboarding->appHost();
        $onboardUrl = route('mikrotik.onboard', ['token' => $record->token]);
        $syncUrl = route('mikrotik.sync', ['token' => $record->token]);
        $mode = str_starts_with($onboardUrl, 'https://') ? 'https' : 'http';
        $secret = (string) $record->webhook_secret;

        $syncScriptBody = "/tool fetch mode={$mode} url=\\\"{$syncUrl}\\\" http-header-field=\\\"X-Router-Secret: {$secret}\\\" dst-path=mywifi-sync.rsc; :delay 1s; :if ([:len [/file find name=\\\"mywifi-sync.rsc\\\"]] > 0) do={ /import mywifi-sync.rsc; /file remove mywifi-sync.rsc }";

        $lines = [
            '# MyWiFi Zero-Touch CGNAT Onboarding Script',
            ':put "[MyWiFi] Reading router information..."',
            ':local sysId [/system identity get name]',
            ':local sysModel [/system resource get board-name]',
            ':local sysVer [/system resource get version]',
            ':local sysArch [/system resource get architecture-name]',
            ':local hsServer ""',
            ':local hsIface ""',
            ':if ([:len [/ip hotspot find]] > 0) do={ :local hsId ([/ip hotspot find]->0); :set hsServer [/ip hotspot get $hsId name]; :set hsIface [/ip hotspot get $hsId interface] }',
            ":if ([:len [/ip hotspot walled-garden find dst-host=\"{$appHost}\"]] = 0) do={ /ip hotspot walled-garden add dst-host=\"{$appHost}\" action=allow comment=\"MyWiFi Portal\" }",
            ":put \"[MyWiFi] Registering router at {$onboardUrl}...\"",
            ':local payload ("{\\"identity\\":\\"" . $sysId . "\\",\\"model\\":\\"" . $sysModel . "\\",\\"routeros_version\\":\\"" . $sysVer . "\\",\\"architecture\\":\\"" . $sysArch . "\\",\\"hotspot_server\\":\\"" . $hsServer . "\\",\\"hotspot_interface\\":\\"" . $hsIface . "\\"}")',
            "/tool fetch mode={$mode} url=\"{$onboardUrl}\" http-method=post http-header-field=\"Content-Type: application/json,X-Router-Secret: {$secret}\" http-data=\$payload keep-result=no",
            ':put "[MyWiFi] Installing 10-second sync scheduler..."',
            ':if ([:len [/system script find name="mywifi-sync"]] > 0) do={ /system script remove [find name="mywifi-sync"] }',
            "/system script add name=\"mywifi-sync\" policy=read,write,test source=\"{$syncScriptBody}\"",
            ':if ([:len [/system scheduler find name="mywifi-sync"]] > 0) do={ /system scheduler remove [find name="mywifi-sync"] }',
            '/system scheduler add name="mywifi-sync" interval=10s on-event="/system script run mywifi-sync" start-time=startup',
            ':if ([:len [/file find name="mywifi-onboard.rsc"]] > 0) do={ /file remove mywifi-onboard.rsc }',
            ':put "[MyWiFi] Onboarding complete!"',
        ];

        return response(
            implode("\n", $lines)."\n",
            200,
            ['Content-Type' => 'text/plain; charset=utf-8']
        );
    }

    public function onboard(Request $request, string $token): JsonResponse
    {
        $record = RouterOnboardingToken::where('token', $token)->first();

        if (! $record || ! $record->isValid()) {
            return response()->json([
                'message' => 'Onboarding token is invalid or expired.',
            ], 410);
        }

        $providedSecret = (string) $request->header('X-Router-Secret');
        $expectedSecret = (string) $record->webhook_secret;

        if ($providedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json([
                'message' => 'Unauthorised onboarding request.',
            ], 401);
        }

        $data = $request->validate([
            'identity' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'routeros_version' => ['nullable', 'string', 'max:255'],
            'architecture' => ['nullable', 'string', 'max:255'],
            'hotspot_server' => ['nullable', 'string', 'max:255'],
            'hotspot_interface' => ['nullable', 'string', 'max:255'],
        ]);

        $router = DB::transaction(function () use ($record, $data): Router {
            $router = Router::create([
                'location_id' => $record->location_id,
                'connection_mode' => 'pull',
                'name' => $record->router_name ?: ($data['identity'] ?? 'MikroTik Router'),
                'host' => 'cgnat-pull',
                'api_port' => 8729,
                'username' => 'pull-agent',
                'password' => Str::random(32),
                'use_ssl' => true,
                'is_active' => true,
                'identity' => $data['identity'] ?? null,
                'model' => $data['model'] ?? null,
                'routeros_version' => $data['routeros_version'] ?? null,
                'architecture' => $data['architecture'] ?? null,
                'hotspot_server' => $data['hotspot_server'] ?: null,
                'hotspot_interface' => $data['hotspot_interface'] ?: null,
                'webhook_secret' => $record->webhook_secret,
                'onboarding_status' => 'onboarded',
                'onboarded_at' => now(),
                'last_connected_at' => now(),
                'last_connection_error' => null,
            ]);

            $record->update([
                'used_at' => now(),
                'router_id' => $router->id,
            ]);

            return $router;
        });

        return response()->json([
            'message' => 'Router onboarded successfully.',
            'router_id' => $router->id,
        ]);
    }

    public function sync(
        Request $request,
        string $token,
        RouterOnboardingService $onboarding,
        RouterProvisioningService $provisioning,
        MikrotikService $mikrotik
    ): Response {
        $record = RouterOnboardingToken::where('token', $token)
            ->with('router')
            ->first();

        $router = $record?->router;

        if (! $router) {
            return response(
                "# Router not found.\n",
                404,
                ['Content-Type' => 'text/plain; charset=utf-8']
            );
        }

        $providedSecret = (string) $request->header('X-Router-Secret');
        $expectedSecret = (string) $router->webhook_secret;

        if (
            $expectedSecret === ''
            || $providedSecret === ''
            || ! hash_equals($expectedSecret, $providedSecret)
        ) {
            return response(
                "# Unauthorised.\n",
                401,
                ['Content-Type' => 'text/plain; charset=utf-8']
            );
        }

        $router->update([
            'last_connected_at' => now(),
            'last_connection_error' => null,
        ]);

        $lines = [
            '# MyWiFi Pull Sync',
        ];

        $profile = $provisioning->ensureProfile($router);
        $desiredHash = $provisioning->computeDesiredHash($router);

        if ($profile->applied_config_hash !== $desiredHash) {
            $packages = Package::where('location_id', $router->location_id)
                ->where('is_active', true)
                ->get();

            $onLoginScript = str_replace(
                ['\\', '"', '$'],
                ['\\\\', '\\"', '\\$'],
                $onboarding->buildOnLoginScript($router)
            );

            foreach ($packages as $package) {
                $profileName = 'mywifi-package-'.$package->id;
                $rateLimit = $package->upload_speed.'M/'.$package->download_speed.'M';
                $sessionTimeout = $mikrotik->formatRouterOsDuration(
                    $package->validity_minutes
                );

                $lines[] = ":if ([:len [/ip hotspot user profile find name=\"{$profileName}\"]] = 0) do={ /ip hotspot user profile add name=\"{$profileName}\" rate-limit=\"{$rateLimit}\" shared-users=1 session-timeout={$sessionTimeout} on-login=\"{$onLoginScript}\" } else={ /ip hotspot user profile set [find name=\"{$profileName}\"] rate-limit=\"{$rateLimit}\" shared-users=1 session-timeout={$sessionTimeout} on-login=\"{$onLoginScript}\" }";
            }

            $portalHtmlUrl = route('mikrotik.portal-html', ['token' => $token]);
            $fetchMode = str_starts_with($portalHtmlUrl, 'https://') ? 'https' : 'http';
            $escapedSecret = $this->escapeRscString($expectedSecret);
            $lines[] = ":if ([:len [/ip hotspot find]] > 0) do={ :local hsProf [/ip hotspot get ([/ip hotspot find]->0) profile]; :local hsDir [/ip hotspot profile get [find name=\$hsProf] html-directory]; /tool fetch mode={$fetchMode} url=\"{$portalHtmlUrl}\" http-header-field=\"X-Router-Secret: {$escapedSecret}\" dst-path=(\$hsDir . \"/login.html\") }";

            $profile->update([
                'desired_config_hash' => $desiredHash,
                'applied_config_hash' => $desiredHash,
                'last_apply_status' => 'synced',
                'last_applied_at' => now(),
                'last_apply_error' => null,
            ]);
        }

        DB::transaction(function () use ($router, $mikrotik, &$lines): void {
            $toProvision = WifiSession::with('package')
                ->where('router_id', $router->id)
                ->where('status', 'provisioning')
                ->lockForUpdate()
                ->get();

            foreach ($toProvision as $session) {
                $username = $this->escapeRscString(
                    $session->hotspot_username
                );

                $password = $this->escapeRscString(
                    (string) $session->hotspot_password
                );

                $profile = 'mywifi-package-'.$session->package_id;

                $limitUptime = $session->package
                    ? $mikrotik->formatRouterOsDuration(
                        $session->package->validity_minutes
                    )
                    : null;

                $normalizedMac = $session->device_mac !== null
                    ? strtoupper(trim($session->device_mac))
                    : '';

                $hasValidMac = $normalizedMac !== ''
                    && preg_match(
                        '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',
                        $normalizedMac
                    ) === 1;

                $extraArgs = '';

                if ($limitUptime !== null) {
                    $extraArgs .= " limit-uptime={$limitUptime}";
                }

                if ($hasValidMac) {
                    $extraArgs .= " mac-address={$normalizedMac}";
                }

                // Create the hotspot user if missing, otherwise synchronize its credentials and settings.
                $lines[] = ":if ([:len [/ip hotspot user find name=\"{$username}\"]] = 0) do={ /ip hotspot user add name=\"{$username}\" password=\"{$password}\" profile=\"{$profile}\"{$extraArgs} disabled=no } else={ /ip hotspot user set [find name=\"{$username}\"] password=\"{$password}\" profile=\"{$profile}\"{$extraArgs} disabled=no }";

                $session->update([
                    'status' => 'provisioned',
                    'authorized_at' => now(),
                    'last_error' => null,
                    'metadata' => array_merge(
                        $session->metadata ?? [],
                        ['mac_locked_on_router' => $hasValidMac]
                    ),
                ]);
            }

            $toBindMac = WifiSession::with('package')
                ->where('router_id', $router->id)
                ->where('status', 'active')
                ->lockForUpdate()
                ->get();

            foreach ($toBindMac as $session) {
                if (
                    $session->expires_at === null
                    && $session->package
                    && $session->package->validity_minutes > 0
                ) {
                    $startedAt = $session->started_at ?? now();

                    $session->update([
                        'started_at' => $startedAt,
                        'expires_at' => $startedAt->copy()->addMinutes(
                            $session->package->validity_minutes
                        ),
                    ]);
                }

                if ($session->device_mac === null) {
                    continue;
                }

                $metadata = $session->metadata ?? [];

                if (! empty($metadata['mac_locked_on_router'])) {
                    continue;
                }

                $normalizedMac = strtoupper(
                    trim((string) $session->device_mac)
                );

                if (
                    preg_match(
                        '/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/',
                        $normalizedMac
                    ) !== 1
                ) {
                    continue;
                }

                $username = $this->escapeRscString(
                    $session->hotspot_username
                );

                $lines[] = "/ip hotspot user set [find name=\"{$username}\"] mac-address={$normalizedMac}";

                $session->update([
                    'metadata' => array_merge($metadata, [
                        'mac_locked_on_router' => true,
                    ]),
                ]);
            }

            $toExpire = WifiSession::where('router_id', $router->id)
                ->where(function ($query): void {
                    $query->where('status', 'expiring')
                        ->orWhere(function ($sub): void {
                            $sub->whereIn('status', ['active', 'provisioned'])
                                ->whereNotNull('expires_at')
                                ->where('expires_at', '<=', now());
                        });
                })
                ->lockForUpdate()
                ->get();

            foreach ($toExpire as $session) {
                $username = $this->escapeRscString(
                    $session->hotspot_username
                );

                $lines[] = "/ip hotspot active remove [find user=\"{$username}\"]";
                $lines[] = "/ip hotspot user remove [find name=\"{$username}\"]";

                $session->update([
                    'status' => 'expired',
                    'disconnected_at' => now(),
                    'last_error' => null,
                ]);
            }
        });

        return response(
            implode("\n", $lines)."\n",
            200,
            ['Content-Type' => 'text/plain; charset=utf-8']
        );
    }

    public function portalHtml(
        Request $request,
        string $token,
        RouterProvisioningService $provisioning
    ): Response {
        $record = RouterOnboardingToken::where('token', $token)
            ->with('router')
            ->first();

        $router = $record?->router;

        if (! $router) {
            return response(
                "<!-- Router not found -->\n",
                404,
                ['Content-Type' => 'text/html; charset=utf-8']
            );
        }

        $providedSecret = (string) $request->header('X-Router-Secret');
        $expectedSecret = (string) $router->webhook_secret;

        if (
            $expectedSecret === ''
            || $providedSecret === ''
            || ! hash_equals($expectedSecret, $providedSecret)
        ) {
            return response(
                "<!-- Unauthorised -->\n",
                401,
                ['Content-Type' => 'text/html; charset=utf-8']
            );
        }

        return response(
            $provisioning->generateCaptivePortalHtml($router),
            200,
            ['Content-Type' => 'text/html; charset=utf-8']
        );
    }

    private function escapeRscString(string $value): string
    {
        return str_replace(
            ['\\', '"', '$'],
            ['\\\\', '\\"', '\\$'],
            $value
        );
    }
}

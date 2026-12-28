<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\Router;
use App\Models\RouterConfigProfile;
use App\Models\WifiSession;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerPortalController extends Controller
{
    public function index(Request $request): View
    {
        $routerId = $request->integer('router') ?: null;
        $locationId = $request->integer('location') ?: null;

        $router = $routerId
            ? Router::where('is_active', true)->find($routerId)
            : null;

        if ($router && ! $locationId) {
            $locationId = $router->location_id;
        }

        $packages = Package::with('location')
            ->where('is_active', true)
            ->whereHas('location', function ($query) use ($locationId): void {
                $query->where('is_active', true);

                if ($locationId) {
                    $query->where('id', $locationId);
                }
            })
            ->orderBy('price')
            ->get();

        $deviceMac = $request->query('mac');
        $rawLoginUrl = $request->query('link-login-only')
            ?: $request->query('link-login')
            ?: $request->query('link_login');
        $hotspotLoginUrl = $this->sanitizeHotspotLoginUrl(
            is_string($rawLoginUrl) ? $rawLoginUrl : null
        );

        $rawOrigUrl = $request->query('link-orig')
            ?: $request->query('link_orig');
        $redirectAfterLoginUrl = $this->sanitizeRedirectUrl(
            is_string($rawOrigUrl) ? $rawOrigUrl : null
        );

        $normalizedMac = is_string($deviceMac) && preg_match('/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/', trim($deviceMac)) === 1
            ? strtoupper(trim($deviceMac))
            : null;

        $expiredNotice = null;
        $activeExpiresAt = null;

        if ($normalizedMac !== null) {
            $activeSession = WifiSession::where('device_mac', $normalizedMac)
                ->where(function ($query): void {
                    $query->where(function ($active): void {
                        $active->where('status', 'active')
                            ->whereNotNull('expires_at')
                            ->where('expires_at', '>', now());
                    })->orWhere('status', 'provisioned');
                })
                ->latest()
                ->first();

            if ($activeSession) {
                $activeExpiresAt = $activeSession->expires_at?->toISOString();
            } else {
                $recentExpired = WifiSession::where('device_mac', $normalizedMac)
                    ->whereIn('status', ['expired', 'expiring'])
                    ->where('updated_at', '>=', now()->subHours(24))
                    ->latest()
                    ->first();

                if ($recentExpired) {
                    $expiredNotice = 'Connection time expired. Choose a package below to get back online.';
                }
            }
        }

        $routerError = strtolower(trim((string) $request->query('error', '')));
        if ($expiredNotice === null && $routerError !== '' && (
            str_contains($routerError, 'uptime')
            || str_contains($routerError, 'session')
            || str_contains($routerError, 'expired')
            || str_contains($routerError, 'timeout')
        )) {
            $expiredNotice = 'Connection time expired. Choose a package below to get back online.';
        }

        return view('customer.portal', [
            'packages' => $packages,
            'deviceMac' => $deviceMac,
            'hotspotLoginUrl' => $hotspotLoginUrl,
            'redirectAfterLoginUrl' => $redirectAfterLoginUrl,
            'routerId' => $router?->id,
            'expiredNotice' => $expiredNotice,
            'activeExpiresAt' => $activeExpiresAt,
        ]);
    }

    private function sanitizeHotspotLoginUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return null;
        }

        // Allow private/RFC1918 router IPs (standard MikroTik HotSpot gateway).
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            $isPublicIp = filter_var(
                $host,
                FILTER_VALIDATE_IP,
                FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
            ) !== false;

            return $isPublicIp ? null : trim($url);
        }

        // Allow configured router HotSpot DNS names or local domains.
        if (str_ends_with($host, '.local') || str_ends_with($host, '.lan')) {
            return trim($url);
        }

        $allowedHosts = RouterConfigProfile::query()
            ->whereNotNull('dns_name')
            ->pluck('dns_name')
            ->map(fn (string $name): string => strtolower(trim($name)))
            ->filter()
            ->all();

        $routerHosts = Router::query()
            ->whereNotNull('hotspot_url')
            ->pluck('hotspot_url')
            ->map(fn (string $hotspotUrl): string => strtolower((string) parse_url($hotspotUrl, PHP_URL_HOST)))
            ->filter()
            ->all();

        if (in_array($host, array_merge($allowedHosts, $routerHosts), true)) {
            return trim($url);
        }

        // Allow standard MikroTik HotSpot /login endpoints even when a custom public dns-name is used.
        $path = strtolower((string) ($parts['path'] ?? ''));
        if ($path === '/login') {
            return trim($url);
        }

        return null;
    }

    private function sanitizeRedirectUrl(?string $url): ?string
    {
        if ($url === null || trim($url) === '') {
            return null;
        }

        $parts = parse_url(trim($url));

        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['http', 'https'], true) ? trim($url) : null;
    }
}

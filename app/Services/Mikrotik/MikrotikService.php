<?php

namespace App\Services\Mikrotik;

use App\Models\Package;
use App\Models\Router;
use RouterOS\Client;
use RouterOS\Query;
use RuntimeException;

class MikrotikService
{
    public function connect(Router $router, bool $allowInactive = false): Client
    {
        if (! $allowInactive && ! $router->is_active) {
            throw new RuntimeException('Router is inactive.');
        }

        return new Client([
            'host' => $router->host,
            'user' => $router->username,
            'pass' => $router->password,
            'port' => $router->api_port,
            'ssl' => $router->use_ssl,
            'timeout' => 5,
            'socket_timeout' => 5,
            'attempts' => 1,
            'delay' => 0,
        ]);
    }

    public function getIdentity(Router $router): array
    {
        $client = $this->connect($router);

        return $client->query(
            new Query('/system/identity/print')
        )->read();
    }

    /**
     * List HotSpot servers configured on the router.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHotspotServers(Router $router): array
    {
        $client = $this->connect($router, true);

        return $client->query(new Query('/ip/hotspot/print'))->read();
    }

    /**
     * List walled-garden entries configured on the router.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getWalledGardenEntries(Router $router): array
    {
        $client = $this->connect($router, true);

        return $client->query(new Query('/ip/hotspot/walled-garden/print'))->read();
    }

    /**
     * Ensure the given host is allowed in the HotSpot walled garden.
     */
    public function ensureWalledGardenHost(Router $router, string $host): bool
    {
        $client = $this->connect($router, true);

        $search = new Query('/ip/hotspot/walled-garden/print');
        $search->where('dst-host', $host);

        $existing = $client->query($search)->read();

        if (! empty($existing)) {
            return false;
        }

        $add = new Query('/ip/hotspot/walled-garden/add');
        $add->equal('dst-host', $host);
        $add->equal('action', 'allow');
        $add->equal('comment', 'MyWiFi Portal');

        $client->query($add)->read();

        return true;
    }

    /**
     * Create or update a HotSpot profile for a package.
     */
    public function ensurePackageProfile(
        Router $router,
        Package $package,
        ?string $onLoginScript = null
    ): string {
        $client = $this->connect($router, true);

        $profileName = 'mywifi-package-'.$package->id;

        // RouterOS rate-limit format: upload/download.
        $rateLimit = $package->upload_speed.'M/'
            .$package->download_speed.'M';
        $sessionTimeout = $this->formatRouterOsDuration($package->validity_minutes);

        $search = new Query('/ip/hotspot/user/profile/print');
        $search->where('name', $profileName);

        $profiles = $client->query($search)->read();

        if (! empty($profiles)) {
            $profileId = $profiles[0]['.id'] ?? null;

            if (! $profileId) {
                throw new RuntimeException(
                    'Could not identify the existing HotSpot profile.'
                );
            }

            $update = new Query('/ip/hotspot/user/profile/set');
            $update->equal('.id', $profileId);
            $update->equal('rate-limit', $rateLimit);
            $update->equal('shared-users', '1');
            $update->equal('session-timeout', $sessionTimeout);

            if ($onLoginScript !== null) {
                $update->equal('on-login', $onLoginScript);
            }

            $client->query($update)->read();

            return $profileName;
        }

        $create = new Query('/ip/hotspot/user/profile/add');
        $create->equal('name', $profileName);
        $create->equal('rate-limit', $rateLimit);
        $create->equal('shared-users', '1');
        $create->equal('session-timeout', $sessionTimeout);

        if ($onLoginScript !== null) {
            $create->equal('on-login', $onLoginScript);
        }

        $client->query($create)->read();

        return $profileName;
    }

    /**
     * Format minutes into a RouterOS duration string (e.g. 90m, 1d00:00:00).
     */
    public function formatRouterOsDuration(int $minutes): string
    {
        $totalMinutes = max(1, $minutes);
        $days = intdiv($totalMinutes, 1440);
        $hours = intdiv($totalMinutes % 1440, 60);
        $mins = $totalMinutes % 60;

        if ($days > 0) {
            return sprintf('%dd%02d:%02d:00', $days, $hours, $mins);
        }

        return sprintf('%02d:%02d:00', $hours, $mins);
    }

    /**
     * Create a customer HotSpot account.
     */
    public function createHotspotUser(
        Router $router,
        Package $package,
        string $username,
        string $password,
        ?string $deviceMac = null
    ): array {
        $client = $this->connect($router);

        // Check whether this account already exists.
        $search = new Query('/ip/hotspot/user/print');
        $search->where('name', $username);

        $users = $client->query($search)->read();

        if (! empty($users)) {
            return $users[0];
        }

        $profile = $this->ensurePackageProfile($router, $package);

        $query = new Query('/ip/hotspot/user/add');
        $query->equal('name', $username);
        $query->equal('password', $password);
        $query->equal('profile', $profile);
        $query->equal('limit-uptime', $this->formatRouterOsDuration($package->validity_minutes));
        $query->equal('disabled', 'no');

        $normalizedMac = $deviceMac !== null ? strtoupper(trim($deviceMac)) : '';
        if ($normalizedMac !== '' && preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $normalizedMac) === 1) {
            $query->equal('mac-address', $normalizedMac);
        }

        $client->query($query)->read();

        // Retrieve the created account and its RouterOS ID.
        $verify = new Query('/ip/hotspot/user/print');
        $verify->where('name', $username);

        $createdUsers = $client->query($verify)->read();

        if (empty($createdUsers)) {
            throw new RuntimeException('HotSpot user creation could not be verified.');
        }

        return $createdUsers[0];
    }

    /**
     * Bind an existing HotSpot user account to a specific client MAC address.
     */
    public function bindHotspotUserMac(
        Router $router,
        string $username,
        string $deviceMac
    ): bool {
        $normalizedMac = strtoupper(trim($deviceMac));

        if (preg_match('/^([0-9A-F]{2}:){5}[0-9A-F]{2}$/', $normalizedMac) !== 1) {
            return false;
        }

        $client = $this->connect($router);

        $search = new Query('/ip/hotspot/user/print');
        $search->where('name', $username);

        $users = $client->query($search)->read();

        if (empty($users) || empty($users[0]['.id'])) {
            return false;
        }

        $update = new Query('/ip/hotspot/user/set');
        $update->equal('.id', $users[0]['.id']);
        $update->equal('mac-address', $normalizedMac);

        $client->query($update)->read();

        return true;
    }

    /**
     * Clear any MAC address binding on an existing HotSpot user account.
     */
    public function clearHotspotUserMac(
        Router $router,
        string $username
    ): bool {
        $client = $this->connect($router);

        $search = new Query('/ip/hotspot/user/print');
        $search->where('name', $username);

        $users = $client->query($search)->read();

        if (empty($users) || empty($users[0]['.id'])) {
            return false;
        }

        $update = new Query('/ip/hotspot/user/set');
        $update->equal('.id', $users[0]['.id']);
        $update->equal('mac-address', '00:00:00:00:00:00');

        $client->query($update)->read();

        return true;
    }

    /**
     * Find a genuinely connected HotSpot user on the router.
     */
    public function getActiveHotspotSession(
        Router $router,
        string $username
    ): ?array {
        $client = $this->connect($router);

        $query = new Query('/ip/hotspot/active/print');
        $query->where('user', $username);

        $sessions = $client->query($query)->read();

        return ! empty($sessions) ? $sessions[0] : null;
    }

    /**
     * Disconnect an active HotSpot session.
     */
    public function disconnectHotspotUser(
        Router $router,
        string $username
    ): int {
        $client = $this->connect($router);

        $search = new Query('/ip/hotspot/active/print');
        $search->where('user', $username);

        $sessions = $client->query($search)->read();

        $removed = 0;

        foreach ($sessions as $session) {
            if (empty($session['.id'])) {
                continue;
            }

            $remove = new Query('/ip/hotspot/active/remove');
            $remove->equal('.id', $session['.id']);

            $client->query($remove)->read();

            $removed++;
        }

        return $removed;
    }

    /**
     * Remove a customer's HotSpot account.
     */
    public function removeHotspotUser(
        Router $router,
        string $username
    ): int {
        $client = $this->connect($router);

        $search = new Query('/ip/hotspot/user/print');
        $search->where('name', $username);

        $users = $client->query($search)->read();

        $removed = 0;

        foreach ($users as $user) {
            if (empty($user['.id'])) {
                continue;
            }

            $remove = new Query('/ip/hotspot/user/remove');
            $remove->equal('.id', $user['.id']);

            $client->query($remove)->read();

            $removed++;
        }

        return $removed;
    }
}

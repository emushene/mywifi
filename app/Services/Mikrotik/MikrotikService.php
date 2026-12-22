<?php

namespace App\Services\Mikrotik;

use App\Models\Package;
use App\Models\Router;
use RouterOS\Client;
use RouterOS\Query;
use RuntimeException;

class MikrotikService
{
    public function connect(Router $router): Client
    {
        if (! $router->is_active) {
            throw new RuntimeException('Router is inactive.');
        }

        return new Client([
            'host' => $router->host,
            'user' => $router->username,
            'pass' => $router->password,
            'port' => $router->api_port,
            'ssl' => $router->use_ssl,
            'timeout' => 5,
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
     * Create or update a HotSpot profile for a package.
     */
    public function ensurePackageProfile(
        Router $router,
        Package $package
    ): string {
        $client = $this->connect($router);

        $profileName = 'mywifi-package-'.$package->id;

        // RouterOS rate-limit format: upload/download.
        $rateLimit = $package->upload_speed.'M/'
            .$package->download_speed.'M';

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

            $client->query($update)->read();

            return $profileName;
        }

        $create = new Query('/ip/hotspot/user/profile/add');
        $create->equal('name', $profileName);
        $create->equal('rate-limit', $rateLimit);
        $create->equal('shared-users', '1');

        $client->query($create)->read();

        return $profileName;
    }

    /**
     * Create a customer HotSpot account.
     */
    public function createHotspotUser(
        Router $router,
        Package $package,
        string $username,
        string $password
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
        $query->equal('disabled', 'no');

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

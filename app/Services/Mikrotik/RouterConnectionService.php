<?php

namespace App\Services\Mikrotik;

use App\Models\Router;
use Illuminate\Http\RedirectResponse;
use RouterOS\Client;

class RouterConnectionService
{
    public function test(Router $router): array
    {
        $client = new Client([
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

        $identity = $client
            ->query('/system/identity/print')
            ->read();

        $resource = $client
            ->query('/system/resource/print')
            ->read();

        $identity = $identity[0] ?? [];
        $resource = $resource[0] ?? [];

        return [
            'identity' => $identity['name'] ?? 'Unknown',
            'model' => $resource['board-name'] ?? 'Unknown',
            'version' => $resource['version'] ?? 'Unknown',
            'architecture' => $resource['architecture-name'] ?? 'Unknown',
        ];
    }

    public function testConnection(
        Router $router,
        RouterConnectionService $connectionService
    ): RedirectResponse {
        try {
            $result = $connectionService->test($router);

            $router->update([
                'identity' => $result['identity'],
                'model' => $result['model'],
                'last_connected_at' => now(),
                'last_connection_error' => null,
            ]);

            return redirect()
                ->route('admin.routers.index')
                ->with('success', "Connected successfully to {$result['identity']} (RouterOS {$result['version']}).");
        } catch (\Throwable $exception) {
            report($exception);

            $router->update([
                'last_connection_error' => 'Connection failed. Check router reachability and API credentials.',
            ]);

            return redirect()
                ->route('admin.routers.index')
                ->with('error', 'Router connection failed. Check the router IP, API port, firewall and credentials.');
        }
    }
}

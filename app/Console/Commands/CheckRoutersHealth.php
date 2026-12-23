<?php

namespace App\Console\Commands;

use App\Models\Router;
use App\Services\Mikrotik\RouterConnectionService;
use Illuminate\Console\Command;
use Throwable;

class CheckRoutersHealth extends Command
{
    protected $signature = 'routers:check-health';

    protected $description = 'Verify connectivity and health for active MikroTik routers';

    public function handle(RouterConnectionService $connectionService): int
    {
        $routers = Router::where('is_active', true)->get();

        $healthy = 0;
        $offline = 0;

        foreach ($routers as $router) {
            if ($router->isPullMode()) {
                $isOnline = $router->last_connected_at !== null
                    && $router->last_connected_at->greaterThan(now()->subMinutes(2));

                $router->update([
                    'vpn_status' => $isOnline ? 'connected' : 'disconnected',
                ]);

                $isOnline ? $healthy++ : $offline++;

                continue;
            }

            try {
                $result = $connectionService->test($router);

                $router->update([
                    'identity' => $result['identity'],
                    'model' => $result['model'],
                    'routeros_version' => $result['version'],
                    'architecture' => $result['architecture'],
                    'vpn_status' => 'connected',
                    'vpn_last_handshake_at' => now(),
                    'last_connected_at' => now(),
                    'last_connection_error' => null,
                ]);

                $healthy++;
            } catch (Throwable $exception) {
                $router->update([
                    'vpn_status' => 'disconnected',
                    'last_connection_error' => 'Health check failed: '.$exception->getMessage(),
                ]);

                $offline++;
            }
        }

        $this->info("Router health check complete: {$healthy} online, {$offline} offline.");

        return self::SUCCESS;
    }
}

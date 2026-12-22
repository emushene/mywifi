<?php

namespace App\Console\Commands;

use App\Services\Mikrotik\WifiAccessService;
use Illuminate\Console\Command;

class ExpireWifiSessions extends Command
{
    protected $signature = 'wifi:expire-sessions';

    protected $description = 'Disconnect expired Wi-Fi sessions';

    public function handle(WifiAccessService $service): int
    {
        $count = $service->expireDueSessions();

        $this->info("Expired Wi-Fi sessions processed: {$count}");

        return self::SUCCESS;
    }
}

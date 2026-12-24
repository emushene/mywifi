<?php

namespace App\Http\Controllers\Mikrotik;

use App\Http\Controllers\Controller;
use App\Models\Router;
use App\Models\WifiSession;
use App\Services\Mikrotik\WifiAccessService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class HotspotLoginController extends Controller
{
    /**
     * Receive a successful HotSpot login notification from MikroTik.
     */
    public function handle(
        Request $request,
        WifiAccessService $wifiAccess
    ): JsonResponse {
        $providedSecret = (string) $request->header(
            'X-Router-Secret'
        );

        $routerId = (int) $request->input('router_id', 0);
        $router = $routerId > 0 ? Router::find($routerId) : null;

        $routerSecret = (string) ($router?->webhook_secret ?? '');
        $globalSecret = (string) config(
            'services.mikrotik.webhook_secret'
        );

        $validRouterSecret = $routerSecret !== ''
            && $providedSecret !== ''
            && hash_equals($routerSecret, $providedSecret);

        $validGlobalSecret = $globalSecret !== ''
            && $providedSecret !== ''
            && hash_equals($globalSecret, $providedSecret);

        if (! $validRouterSecret && ! $validGlobalSecret) {
            return response()->json([
                'message' => 'Unauthorised router notification.',
            ], 401);
        }

        $data = $request->validate([
            'router_id' => ['required', 'integer', 'min:1'],
            'username' => ['required', 'string', 'max:100'],
            'mac_address' => [
                'nullable',
                'regex:/^([0-9A-Fa-f]{2}:){5}[0-9A-Fa-f]{2}$/',
            ],
        ]);

        $session = WifiSession::where(
            'router_id',
            $data['router_id']
        )
            ->where('hotspot_username', $data['username'])
            ->first();

        if (! $session) {
            return response()->json([
                'message' => 'Wi-Fi session not found.',
            ], 404);
        }

        try {
            $session = $wifiAccess->activateOnFirstLogin(
                $session,
                $data['mac_address'] ?? null
            );

            return response()->json([
                'message' => 'Wi-Fi session activated.',
                'status' => $session->status,
                'started_at' => $session->started_at,
                'expires_at' => $session->expires_at,
            ]);
        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }
    }
}

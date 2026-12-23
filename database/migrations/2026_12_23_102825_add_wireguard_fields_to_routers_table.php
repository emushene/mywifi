<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->string('vpn_status')->default('pending')->after('connection_mode');
            $table->string('vpn_public_key')->nullable()->after('vpn_status');
            $table->timestamp('vpn_last_handshake_at')->nullable()->after('vpn_public_key');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn([
                'vpn_status',
                'vpn_public_key',
                'vpn_last_handshake_at',
            ]);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->string('routeros_version')->nullable()->after('identity');
            $table->string('architecture')->nullable()->after('routeros_version');
            $table->string('hotspot_server')->nullable()->after('architecture');
            $table->string('hotspot_interface')->nullable()->after('hotspot_server');
            $table->string('hotspot_url')->nullable()->after('hotspot_interface');
            $table->text('webhook_secret')->nullable()->after('hotspot_url');
            $table->string('onboarding_status')->default('pending')->after('webhook_secret');
            $table->timestamp('onboarded_at')->nullable()->after('onboarding_status');
        });
    }

    public function down(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn([
                'routeros_version',
                'architecture',
                'hotspot_server',
                'hotspot_interface',
                'hotspot_url',
                'webhook_secret',
                'onboarding_status',
                'onboarded_at',
            ]);
        });
    }
};

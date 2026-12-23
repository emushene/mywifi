<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('router_config_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('router_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('wan_interface')->default('ether1');
            $table->string('lan_interface')->default('bridge');
            $table->string('lan_cidr')->default('10.10.0.1/24');
            $table->string('dhcp_pool_range')->default('10.10.0.10-10.10.0.254');
            $table->string('hotspot_ssid')->nullable();
            $table->string('dns_name')->default('wifi.mywifi.local');
            $table->string('portal_url')->nullable();
            $table->unsignedInteger('unactivated_expiry_hours')->default(24);
            $table->string('desired_config_hash', 64)->nullable();
            $table->string('applied_config_hash', 64)->nullable();
            $table->string('last_apply_status')->default('pending');
            $table->timestamp('last_applied_at')->nullable();
            $table->text('last_apply_error')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('router_config_profiles');
    }
};

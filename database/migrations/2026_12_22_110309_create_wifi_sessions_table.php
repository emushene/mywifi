<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wifi_sessions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('payment_id')
                ->unique()
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('router_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();

            $table->foreignId('package_id')
                ->constrained()
                ->restrictOnDelete();

            $table->string('phone_number', 20);
            $table->string('device_mac', 17)->nullable();
            $table->string('router_ip', 45)->nullable();

            $table->string('hotspot_username')->nullable()->unique();
            $table->string('router_user_id')->nullable();

            $table->string('status')->default('pending');

            $table->timestamp('started_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('authorized_at')->nullable();
            $table->timestamp('disconnected_at')->nullable();

            $table->text('last_error')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['router_id', 'status']);
            $table->index(['device_mac', 'status']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wifi_sessions');
    }
};

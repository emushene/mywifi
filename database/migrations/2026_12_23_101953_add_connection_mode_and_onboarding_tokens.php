<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('routers', function (Blueprint $table) {
            $table->string('connection_mode')->default('api')->after('location_id');
        });

        Schema::create('router_onboarding_tokens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('location_id')->constrained()->cascadeOnDelete();
            $table->foreignId('router_id')->nullable()->constrained('routers')->nullOnDelete();
            $table->string('router_name')->nullable();
            $table->string('token', 64)->unique();
            $table->text('webhook_secret');
            $table->timestamp('expires_at');
            $table->timestamp('used_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('router_onboarding_tokens');

        Schema::table('routers', function (Blueprint $table) {
            $table->dropColumn('connection_mode');
        });
    }
};

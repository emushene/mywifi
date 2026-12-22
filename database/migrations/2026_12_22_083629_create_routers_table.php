<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('routers', function (Blueprint $table) {
            $table->id();

            $table->foreignId('location_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('host');
            $table->unsignedInteger('api_port')->default(8728);
            $table->string('username');
            $table->text('password');

            $table->boolean('use_ssl')->default(false);
            $table->boolean('is_active')->default(true);

            $table->string('model')->nullable();
            $table->string('identity')->nullable();
            $table->timestamp('last_connected_at')->nullable();
            $table->text('last_connection_error')->nullable();

            $table->timestamps();

            $table->index(['location_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('routers');
    }
};

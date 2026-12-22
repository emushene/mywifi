
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('packages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('location_id')
                ->constrained()
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('description')->nullable();

            // Price in Kenyan Shillings
            $table->decimal('price', 10, 2);

            // Package validity in minutes
            $table->unsignedInteger('validity_minutes');

            // Speed limits in Mbps
            $table->unsignedInteger('download_speed')->default(5);
            $table->unsignedInteger('upload_speed')->default(2);

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['location_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('packages');
    }
};

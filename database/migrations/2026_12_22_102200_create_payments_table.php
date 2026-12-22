
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();

            $table->foreignId('location_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('package_id')
                ->constrained()
                ->restrictOnDelete();

            // Customer details
            $table->string('phone_number', 20);
            $table->string('device_mac', 17)->nullable();

            // Payment details
            $table->decimal('amount', 10, 2);
            $table->string('currency', 3)->default('KES');
            $table->string('provider')->default('mpesa');
            $table->string('status', 30)->default('pending');

            // Safaricom Daraja identifiers
            $table->string('merchant_request_id')->nullable()->unique();
            $table->string('checkout_request_id')->nullable()->unique();
            $table->string('mpesa_receipt_number')->nullable()->unique();

            $table->string('result_code')->nullable();
            $table->text('result_description')->nullable();

            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->index(['location_id', 'status']);
            $table->index(['phone_number', 'created_at']);
            $table->index(['device_mac', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};

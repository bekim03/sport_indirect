<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('address_id')->nullable()->constrained()->onDelete('set null');
            $table->string('delivery_method', 20); // 'delivery' or 'pickup'
            $table->decimal('service_fee', 8, 2)->default(10.00);
            $table->string('estimated_delivery')->default('3-5 days');
            $table->string('payment_method', 50);

            $table->string('recipient_name');
            $table->string('recipient_phone');

            $table->string('pickup_branch')->nullable(); // Only for pickup
            $table->decimal('totalPrice',10,2)->unsigned();
            $table->string('status',50)->default('Pending');
            $table->timestamps();
        });

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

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

        $table->foreignId('restaurant_id')
            ->constrained('restaurants')
            ->cascadeOnDelete();

        $table->foreignId('customer_id')
            ->constrained('customers')
            ->cascadeOnDelete();

        $table->decimal('total_amount', 10, 2)->default(0);

        $table->enum('status', [
            'pending',
            'confirmed',
            'preparing',
            'ready',
            'delivered',
            'cancelled'
        ])->default('pending');

        $table->text('delivery_address')->nullable();
        $table->text('notes')->nullable();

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

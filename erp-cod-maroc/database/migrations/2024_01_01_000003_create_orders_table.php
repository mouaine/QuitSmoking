<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->string('customer_name');
            $table->string('phone');
            $table->string('city');
            $table->text('address')->nullable();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('landing_page_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->default(1);
            $table->decimal('unit_price', 10, 2);
            $table->decimal('delivery_fee', 10, 2)->default(0);
            $table->decimal('total_price', 10, 2);
            $table->string('source')->default('landing_page');
            $table->enum('status', [
                'nouvelle', 'a_confirmer', 'confirmee', 'expediee', 'livree', 'annulee', 'refusee', 'retour',
            ])->default('nouvelle');
            $table->text('notes')->nullable();
            $table->foreignId('confirmation_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('delivery_agent_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('call_note')->nullable();
            $table->dateTime('callback_at')->nullable();
            $table->string('carrier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->dateTime('confirmed_at')->nullable();
            $table->dateTime('shipped_at')->nullable();
            $table->dateTime('delivered_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

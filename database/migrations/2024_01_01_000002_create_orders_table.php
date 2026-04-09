<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            
            // Solusi: Gunakan unsignedDecimal agar tidak bisa negatif
            $table->unsignedDecimal('amount', 10, 2);
            
            // Solusi: Gunakan enum agar tidak bisa typo
            $table->enum('status', ['pending', 'paid', 'shipped', 'delivered', 'refunded'])->default('pending');
            
            // Solusi: Boolean flag hell telah dihilangkan karena redundan dengan status dan timestamps
            
            $table->timestamp('order_date');
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('refund_requested_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
            
            $table->text('refund_reason')->nullable();
            $table->decimal('refund_amount', 10, 2)->nullable();
            
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('orders');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            
            // Solusi: Gunakan enum
            $table->enum('discount_type', ['fixed', 'percentage']);
            
            // Solusi: Gunakan unsignedDecimal/unsignedInteger
            $table->unsignedDecimal('discount_value', 10, 2);
            $table->unsignedDecimal('min_purchase', 10, 2)->default(0);
            $table->unsignedDecimal('max_discount', 10, 2)->nullable();
            
            $table->unsignedInteger('max_usage')->default(1);
            $table->unsignedInteger('usage_count')->default(0);
            
            // Solusi: Boolean flag hell telah dihilangkan menggunakan logic di controller dan field timestamps
            
            $table->timestamp('valid_from')->nullable();
            $table->timestamp('valid_until')->nullable();
            
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('vouchers');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code', 50)->unique();
            $table->decimal('unit_price', 12, 2);
            $table->decimal('tax_percentage', 5, 2)->default(0);
            $table->integer('stock_on_hand')->default(0);
            $table->timestamps();

            $table->index('stock_on_hand');
        });

        DB::statement('
            ALTER TABLE products
            ADD CONSTRAINT products_stock_check
                CHECK (stock_on_hand >= 0),
            ADD CONSTRAINT products_price_check
                CHECK (unit_price >= 0),
            ADD CONSTRAINT products_tax_check
                CHECK (tax_percentage BETWEEN 0 AND 100)
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
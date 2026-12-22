<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('order_id')
                ->constrained('orders')
                ->cascadeOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->integer('quantity');

            $table->decimal('unit_price', 12, 2);
            $table->decimal('tax_percentage', 5, 2);

            $table->decimal('subtotal', 14, 2);
            $table->decimal('tax_amount', 14, 2);
            $table->decimal('line_total', 14, 2);

            $table->timestamps();

            $table->unique(['order_id', 'product_id']);
            $table->index('product_id');
        });

        DB::statement('
            ALTER TABLE order_items
            ADD CONSTRAINT order_items_quantity_check
                CHECK (quantity > 0),
            ADD CONSTRAINT order_items_price_check
                CHECK (unit_price >= 0),
            ADD CONSTRAINT order_items_tax_check
                CHECK (tax_percentage BETWEEN 0 AND 100),
            ADD CONSTRAINT order_items_totals_check
                CHECK (
                    subtotal = unit_price * quantity
                    AND tax_amount = ROUND(
                        subtotal * tax_percentage / 100, 2
                    )
                    AND line_total = subtotal + tax_amount
                )
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
    }
};
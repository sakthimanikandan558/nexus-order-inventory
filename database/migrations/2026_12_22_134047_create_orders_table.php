<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();

            $table->foreignId('customer_id')
                ->constrained('customers')
                ->restrictOnDelete();

            $table->string('order_number', 40)->unique();

            $table->decimal('subtotal', 14, 2);
            $table->decimal('tax_amount', 14, 2);
            $table->decimal('grand_total', 14, 2);

            $table->decimal('amount_received', 14, 2)->nullable();
            $table->decimal('change_amount', 14, 2)->nullable();

            $table->timestamps();

            $table->index(['customer_id', 'created_at']);
        });

        DB::statement('
            ALTER TABLE orders
            ADD CONSTRAINT orders_totals_check
                CHECK (
                    subtotal >= 0
                    AND tax_amount >= 0
                    AND grand_total = subtotal + tax_amount
                ),
            ADD CONSTRAINT orders_payment_check
                CHECK (
                    (
                        amount_received IS NULL
                        AND change_amount IS NULL
                    )
                    OR
                    (
                        amount_received IS NOT NULL
                        AND change_amount IS NOT NULL
                        AND amount_received >= grand_total
                        AND change_amount = amount_received - grand_total
                    )
                )
        ');
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
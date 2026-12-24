<?php

namespace Tests\Support;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Support\Str;

trait CreatesOrderData
{
    protected function createProduct(
        int $stock = 10,
        string $price = '100.00',
        string $tax = '10.00'
    ): Product {
        return Product::query()->create([
            'name' => 'Test Product',
            'code' => 'TEST-'.Str::upper(Str::random(8)),
            'unit_price' => $price,
            'tax_percentage' => $tax,
            'stock_on_hand' => $stock,
        ]);
    }

    protected function createCustomer(
        string $email = 'customer@example.com'
    ): Customer {
        return Customer::query()->create([
            'name' => 'Test Customer',
            'email' => $email,
        ]);
    }

    protected function orderPayload(
        Product $product,
        int $quantity = 1,
        array $overrides = []
    ): array {
        return array_merge([
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'items' => [
                [
                    'product_id' => $product->id,
                    'quantity' => $quantity,
                ],
            ],
        ], $overrides);
    }
}
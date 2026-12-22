<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        $products = [
            [
                'name' => 'Toothpaste',
                'code' => 'PRD-001',
                'unit_price' => '50.00',
                'tax_percentage' => '8.00',
                'stock_on_hand' => 25,
            ],
            [
                'name' => 'Biscuit',
                'code' => 'PRD-002',
                'unit_price' => '10.00',
                'tax_percentage' => '8.00',
                'stock_on_hand' => 40,
            ],
            [
                'name' => 'Milk 1L',
                'code' => 'PRD-003',
                'unit_price' => '60.00',
                'tax_percentage' => '5.00',
                'stock_on_hand' => 9,
            ],
            [
                'name' => 'Bread',
                'code' => 'PRD-004',
                'unit_price' => '40.00',
                'tax_percentage' => '5.00',
                'stock_on_hand' => 4,
            ],
            [
                'name' => 'Eggs (12)',
                'code' => 'PRD-005',
                'unit_price' => '80.00',
                'tax_percentage' => '0.00',
                'stock_on_hand' => 2,
            ],
            [
                'name' => 'Rice 1kg',
                'code' => 'PRD-006',
                'unit_price' => '65.00',
                'tax_percentage' => '5.00',
                'stock_on_hand' => 0,
            ],
            [
                'name' => 'Cooking Oil 1L',
                'code' => 'PRD-007',
                'unit_price' => '150.00',
                'tax_percentage' => '5.00',
                'stock_on_hand' => 18,
            ],
            [
                'name' => 'Bath Soap',
                'code' => 'PRD-008',
                'unit_price' => '35.00',
                'tax_percentage' => '18.00',
                'stock_on_hand' => 10,
            ],
        ];

        foreach ($products as $product) {
            if (! Product::where('code', $product['code'])->exists()) {
                Product::factory()->create($product);
            }
        }
    }
}
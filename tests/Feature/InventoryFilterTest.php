<?php

namespace Tests\Feature;

use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryFilterTest extends TestCase
{
    use RefreshDatabase;

    public function test_out_of_stock_is_filtered_before_pagination(): void
    {
        foreach (range(1, 15) as $i) {
            Product::factory()->create([
                'code' => sprintf('SKU-%02d', $i),
                'name' => $i === 15 ? 'Other' : 'Tea',
                'stock_on_hand' => $i <= 3 ? 10 : 0,
            ]);
        }

        $this->getJson('/api/products?out_of_stock=1&search=Tea&page=3&per_page=5')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.stock_on_hand', 0)
            ->assertJsonPath('meta.pagination.total', 11)
            ->assertJsonPath('meta.pagination.last_page', 3)
            ->assertJsonPath('meta.inventory.out_of_stock_products', 12);
    }
}

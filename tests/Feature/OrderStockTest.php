<?php

namespace Tests\Feature;

use App\Jobs\SendOrderConfirmationEmail;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use RuntimeException;
use Tests\Support\CreatesOrderData;
use Tests\TestCase;

class OrderStockTest extends TestCase
{
    use RefreshDatabase;
    use CreatesOrderData;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_order_is_rejected_when_stock_is_insufficient(): void
    {
        $product = $this->createProduct(stock: 5);

        $response = $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 6)
        );

        $response->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonStructure([
                'errors' => ['items'],
            ]);

        $this->assertSame(5, $product->fresh()->stock_on_hand);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('customers', 0);

        Queue::assertNothingPushed();
    }

    public function test_out_of_stock_product_cannot_be_ordered(): void
    {
        $product = $this->createProduct(stock: 0);

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product)
        )
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        $this->assertSame(0, $product->fresh()->stock_on_hand);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);

        Queue::assertNothingPushed();
    }

    public function test_order_can_use_exact_available_stock(): void
    {
        $product = $this->createProduct(stock: 5);

        $response = $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 5)
        );

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.items.0.quantity', 5);

        $this->assertSame(0, $product->fresh()->stock_on_hand);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);

        Queue::assertPushed(SendOrderConfirmationEmail::class, 1);
    }

    public function test_multiple_products_deduct_correct_stock(): void
    {
        $firstProduct = $this->createProduct(stock: 10);
        $secondProduct = $this->createProduct(stock: 20);

        $payload = $this->orderPayload($firstProduct, 3);

        $payload['items'][] = [
            'product_id' => $secondProduct->id,
            'quantity' => 5,
        ];

        $this->postJson('/api/orders', $payload)
            ->assertCreated()
            ->assertJsonCount(2, 'data.items')
            ->assertJsonPath('data.subtotal', '800.00')
            ->assertJsonPath('data.tax_amount', '80.00')
            ->assertJsonPath('data.grand_total', '880.00');

        $this->assertSame(7, $firstProduct->fresh()->stock_on_hand);
        $this->assertSame(15, $secondProduct->fresh()->stock_on_hand);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 2);

        Queue::assertPushed(SendOrderConfirmationEmail::class, 1);
    }

    public function test_entire_order_fails_when_one_product_is_unavailable(): void
    {
        $availableProduct = $this->createProduct(stock: 10);
        $unavailableProduct = $this->createProduct(stock: 2);

        $payload = $this->orderPayload($availableProduct, 5);

        $payload['items'][] = [
            'product_id' => $unavailableProduct->id,
            'quantity' => 3,
        ];

        $this->postJson('/api/orders', $payload)
            ->assertStatus(409)
            ->assertJsonPath('success', false);

        $this->assertSame(
            10,
            $availableProduct->fresh()->stock_on_hand
        );

        $this->assertSame(
            2,
            $unavailableProduct->fresh()->stock_on_hand
        );

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('customers', 0);

        Queue::assertNothingPushed();
    }

    public function test_product_cannot_be_ordered_again_after_stock_is_depleted(): void
    {
        $product = $this->createProduct(stock: 5);

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 5)
        )->assertCreated();

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 1)
        )->assertStatus(409);

        $this->assertSame(0, $product->fresh()->stock_on_hand);

        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);

        Queue::assertPushed(SendOrderConfirmationEmail::class, 1);
    }

    public function test_product_appears_in_low_stock_after_order(): void
    {
        config(['inventory.low_stock_threshold' => 10]);

        $product = $this->createProduct(stock: 12);

        $this->getJson('/api/products/low-stock')
            ->assertOk()
            ->assertJsonCount(0, 'data');

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 3)
        )->assertCreated();

        $this->getJson('/api/products/low-stock')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $product->id)
            ->assertJsonPath('data.0.stock_on_hand', 9)
            ->assertJsonPath('data.0.is_low_stock', true);
    }

    public function test_inventory_summary_updates_after_stock_reaches_zero(): void
    {
        config(['inventory.low_stock_threshold' => 10]);

        $product = $this->createProduct(stock: 10);

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 10)
        )->assertCreated();

        $this->getJson('/api/products')
            ->assertOk()
            ->assertJsonPath('meta.inventory.total_products', 1)
            ->assertJsonPath('meta.inventory.low_stock_products', 1)
            ->assertJsonPath('meta.inventory.out_of_stock_products', 1);
    }

    public function test_transaction_rolls_back_when_stock_update_fails(): void
    {
        $product = $this->createProduct(stock: 10);

        $this->withoutExceptionHandling();

        Product::updated(function (Product $updated) use ($product) {
            if ($updated->is($product)) {
                throw new RuntimeException('Simulated stock update failure');
            }
        });

        try {
            $this->postJson(
                '/api/orders',
                $this->orderPayload($product, 3)
            );

            $this->fail('Expected a stock update exception.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated stock update failure',
                $exception->getMessage()
            );
        }

        $this->assertSame(10, $product->fresh()->stock_on_hand);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('customers', 0);

        Queue::assertNothingPushed();
    }
}
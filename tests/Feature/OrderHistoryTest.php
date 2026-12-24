<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesOrderData;
use Tests\TestCase;

class OrderHistoryTest extends TestCase
{
    use RefreshDatabase;
    use CreatesOrderData;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_order_history_only_returns_requested_customer_orders(): void
    {
        $product = $this->createProduct();

        $firstOrder = $this->postJson(
            '/api/orders',
            $this->orderPayload($product)
        )->assertCreated()->json('data.id');

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 1, [
                'customer_email' => 'another@example.com',
            ])
        )->assertCreated();

        $this->getJson('/api/orders/history?email=customer@example.com')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $firstOrder)
            ->assertJsonPath('meta.pagination.total', 1);
    }

    public function test_order_history_returns_newest_orders_first(): void
    {
        $product = $this->createProduct();

        $firstOrder = $this->postJson(
            '/api/orders',
            $this->orderPayload($product)
        )->assertCreated()->json('data.id');

        $secondOrder = $this->postJson(
            '/api/orders',
            $this->orderPayload($product)
        )->assertCreated()->json('data.id');

        $this->getJson('/api/orders/history?email=customer@example.com')
            ->assertOk()
            ->assertJsonPath('data.0.id', $secondOrder)
            ->assertJsonPath('data.1.id', $firstOrder);
    }

    public function test_order_history_pagination_returns_correct_records(): void
    {
        $product = $this->createProduct(stock: 20);

        $orderIds = [];

        for ($i = 0; $i < 12; $i++) {
            $orderIds[] = $this->postJson(
                '/api/orders',
                $this->orderPayload($product)
            )->assertCreated()->json('data.id');
        }

        $url = '/api/orders/history?email=customer@example.com';

        $this->getJson($url.'&page=1&per_page=5')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.id', $orderIds[11])
            ->assertJsonPath('meta.pagination.total', 12)
            ->assertJsonPath('meta.pagination.last_page', 3);

        $this->getJson($url.'&page=2&per_page=5')
            ->assertOk()
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.id', $orderIds[6]);

        $this->getJson($url.'&page=3&per_page=5')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.id', $orderIds[1])
            ->assertJsonPath('data.1.id', $orderIds[0]);
    }

    public function test_page_beyond_last_page_returns_empty_results(): void
    {
        $product = $this->createProduct();

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product)
        )->assertCreated();

        $this->getJson(
            '/api/orders/history?email=customer@example.com&page=50'
        )
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.pagination.total', 1);
    }

    public static function invalidPagination(): array
    {
        return [
            'zero page' => ['page=0', 'page'],
            'negative page' => ['page=-1', 'page'],
            'invalid page' => ['page=abc', 'page'],
            'zero page size' => ['per_page=0', 'per_page'],
            'negative page size' => ['per_page=-5', 'per_page'],
            'page size exceeded' => ['per_page=101', 'per_page'],
        ];
    }

    #[DataProvider('invalidPagination')]
    public function test_invalid_pagination_is_rejected(
        string $query,
        string $field
    ): void {
        $this->getJson(
            '/api/orders/history?email=customer@example.com&'.$query
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);

        $this->getJson('/api/products?'.$query)
            ->assertUnprocessable()
            ->assertJsonValidationErrors($field);
    }

    public function test_customer_without_orders_returns_empty_history(): void
    {
        $this->createCustomer();

        $this->getJson('/api/orders/history?email=customer@example.com')
            ->assertOk()
            ->assertJsonCount(0, 'data')
            ->assertJsonPath('meta.pagination.total', 0);
    }

    public function test_order_history_requires_customer_email(): void
    {
        $this->getJson('/api/orders/history')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('email');
    }

    public function test_order_retains_original_price_after_product_price_changes(): void
    {
        $product = $this->createProduct(
            price: '100.00',
            tax: '10.00'
        );

        $orderId = $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 2)
        )->assertCreated()->json('data.id');

        $product->update([
            'unit_price' => '500.00',
            'tax_percentage' => '18.00',
        ]);

        $this->getJson('/api/orders/'.$orderId)
            ->assertOk()
            ->assertJsonPath('data.items.0.unit_price', '100.00')
            ->assertJsonPath('data.items.0.tax_percentage', '10.00')
            ->assertJsonPath('data.subtotal', '200.00')
            ->assertJsonPath('data.tax_amount', '20.00')
            ->assertJsonPath('data.grand_total', '220.00');
    }

    public function test_each_order_has_a_unique_order_number(): void
    {
        $product = $this->createProduct();

        $firstNumber = $this->postJson(
            '/api/orders',
            $this->orderPayload($product)
        )->assertCreated()->json('data.order_number');

        $secondNumber = $this->postJson(
            '/api/orders',
            $this->orderPayload($product)
        )->assertCreated()->json('data.order_number');

        $this->assertNotEmpty($firstNumber);
        $this->assertNotEmpty($secondNumber);

        $this->assertNotSame($firstNumber, $secondNumber);
    }
}
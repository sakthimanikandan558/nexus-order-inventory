<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesOrderData;
use Tests\TestCase;

class OrderPaymentTest extends TestCase
{
    use RefreshDatabase;
    use CreatesOrderData;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_exact_payment_returns_zero_change(): void
    {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product, 2, [
            'amount_received' => '220.00',
        ]);

        $this->postJson('/api/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.subtotal', '200.00')
            ->assertJsonPath('data.tax_amount', '20.00')
            ->assertJsonPath('data.grand_total', '220.00')
            ->assertJsonPath('data.amount_received', '220.00')
            ->assertJsonPath('data.change_amount', '0.00');
    }

    public function test_excess_payment_returns_correct_change(): void
    {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product, 2, [
            'amount_received' => '500.00',
        ]);

        $this->postJson('/api/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.grand_total', '220.00')
            ->assertJsonPath('data.change_amount', '280.00');
    }

    public function test_underpayment_by_one_paisa_is_rejected(): void
    {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product, 1, [
            'amount_received' => '109.99',
        ]);

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount_received');

        $this->assertSame(10, $product->fresh()->stock_on_hand);

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('customers', 0);

        Queue::assertNothingPushed();
    }

    public static function invalidPayments(): array
    {
        return [
            'negative payment' => ['-100.00'],
            'three decimal places' => ['110.001'],
            'alphabetic payment' => ['invalid'],
            'currency symbol' => ['₹200'],
            'scientific notation' => ['1e3'],
            'maximum digits exceeded' => ['1234567890123.00'],
        ];
    }

    #[DataProvider('invalidPayments')]
    public function test_invalid_payments_are_rejected(
        string $amount
    ): void {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product, 1, [
            'amount_received' => $amount,
        ]);

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('amount_received');

        $this->assertDatabaseCount('orders', 0);

        Queue::assertNothingPushed();
    }

    public function test_order_can_be_created_without_payment(): void
    {
        $product = $this->createProduct();

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product)
        )
            ->assertCreated()
            ->assertJsonPath('data.amount_received', null)
            ->assertJsonPath('data.change_amount', null);
    }

    public function test_product_with_zero_tax_is_calculated_correctly(): void
    {
        $product = $this->createProduct(
            price: '150.00',
            tax: '0.00'
        );

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 2)
        )
            ->assertCreated()
            ->assertJsonPath('data.subtotal', '300.00')
            ->assertJsonPath('data.tax_amount', '0.00')
            ->assertJsonPath('data.grand_total', '300.00');
    }

    public function test_multiple_products_with_different_tax_rates(): void
    {
        $firstProduct = $this->createProduct(
            price: '100.00',
            tax: '5.00'
        );

        $secondProduct = $this->createProduct(
            price: '200.00',
            tax: '18.00'
        );

        $payload = $this->orderPayload($firstProduct, 2);

        $payload['items'][] = [
            'product_id' => $secondProduct->id,
            'quantity' => 1,
        ];

        $this->postJson('/api/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.subtotal', '400.00')
            ->assertJsonPath('data.tax_amount', '46.00')
            ->assertJsonPath('data.grand_total', '446.00');
    }

    public function test_decimal_price_is_calculated_accurately(): void
    {
        $product = $this->createProduct(
            price: '19.99',
            tax: '18.00'
        );

        $this->postJson(
            '/api/orders',
            $this->orderPayload($product, 3)
        )
            ->assertCreated()
            ->assertJsonPath('data.subtotal', '59.97')
            ->assertJsonPath('data.tax_amount', '10.79')
            ->assertJsonPath('data.grand_total', '70.76');
    }
}
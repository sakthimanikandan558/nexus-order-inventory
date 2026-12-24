<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\CreatesOrderData;
use Tests\TestCase;

class OrderValidationTest extends TestCase
{
    use RefreshDatabase;
    use CreatesOrderData;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public static function invalidQuantities(): array
    {
        return [
            'zero quantity' => [0],
            'negative quantity' => [-1],
            'decimal quantity' => [1.5],
            'alphabetic quantity' => ['abc'],
            'null quantity' => [null],
            'empty quantity' => [''],
            'maximum quantity exceeded' => [1000001],
        ];
    }

    #[DataProvider('invalidQuantities')]
    public function test_invalid_product_quantities_are_rejected(
        mixed $quantity
    ): void {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product);

        $payload['items'][0]['quantity'] = $quantity;

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.quantity');

        $this->assertSame(10, $product->fresh()->stock_on_hand);

        $this->assertDatabaseCount('orders', 0);

        Queue::assertNothingPushed();
    }

    public static function invalidCustomerEmails(): array
    {
        return [
            'empty email' => [''],
            'null email' => [null],
            'invalid email' => ['invalid-email'],
            'missing domain' => ['customer@'],
            'missing username' => ['@example.com'],
        ];
    }

    #[DataProvider('invalidCustomerEmails')]
    public function test_invalid_customer_emails_are_rejected(
        mixed $email
    ): void {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product, 1, [
            'customer_email' => $email,
        ]);

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('customer_email');

        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('orders', 0);

        Queue::assertNothingPushed();
    }

    public function test_order_requires_at_least_one_product(): void
    {
        $this->postJson('/api/orders', [
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'items' => [],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_nonexistent_product_is_rejected(): void
    {
        $this->postJson('/api/orders', [
            'customer_name' => 'Test Customer',
            'customer_email' => 'customer@example.com',
            'items' => [
                [
                    'product_id' => 99999999,
                    'quantity' => 1,
                ],
            ],
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.product_id');

        $this->assertDatabaseCount('orders', 0);

        Queue::assertNothingPushed();
    }

    public function test_missing_product_id_is_rejected(): void
    {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product);

        unset($payload['items'][0]['product_id']);

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.product_id');
    }

    public function test_missing_quantity_is_rejected(): void
    {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product);

        unset($payload['items'][0]['quantity']);

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0.quantity');
    }

    public function test_new_customer_requires_a_valid_name(): void
    {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product, 1, [
            'customer_name' => '   ',
        ]);

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('customer_name');

        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_customer_name_cannot_exceed_255_characters(): void
    {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product, 1, [
            'customer_name' => str_repeat('A', 256),
        ]);

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('customer_name');
    }

    public function test_order_cannot_contain_more_than_100_lines(): void
    {
        $product = $this->createProduct(stock: 200);

        $payload = $this->orderPayload($product);

        $payload['items'] = array_fill(0, 101, [
            'product_id' => $product->id,
            'quantity' => 1,
        ]);

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_combined_quantity_cannot_exceed_allowed_limit(): void
    {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product);

        $payload['items'] = [
            [
                'product_id' => $product->id,
                'quantity' => 600000,
            ],
            [
                'product_id' => $product->id,
                'quantity' => 500000,
            ],
        ];

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_client_cannot_override_product_price(): void
    {
        $product = $this->createProduct();

        $payload = $this->orderPayload($product);

        $payload['items'][0]['unit_price'] = '0.01';

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()
            ->assertJsonValidationErrors('items.0');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_existing_customer_name_is_not_overwritten(): void
    {
        $customer = $this->createCustomer();
        $product = $this->createProduct();

        $payload = $this->orderPayload($product, 1, [
            'customer_name' => 'Different Name',
            'customer_email' => ' CUSTOMER@EXAMPLE.COM ',
        ]);

        $this->postJson('/api/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.customer.id', $customer->id);

        $this->assertSame(
            'Test Customer',
            $customer->fresh()->name
        );

        $this->assertDatabaseCount('customers', 1);
    }
}
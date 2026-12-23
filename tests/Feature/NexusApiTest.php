<?php

namespace Tests\Feature;

use App\Jobs\SendOrderConfirmationEmail;
use App\Mail\OrderConfirmationMail;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class NexusApiTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $stock = 10, string $code = 'TEST-01'): Product
    {
        return Product::query()->create([
            'name' => 'Test Product '.$code,
            'code' => $code,
            'unit_price' => '50.00',
            'tax_percentage' => '8.00',
            'stock_on_hand' => $stock,
        ]);
    }

    public function test_existing_customer_order_uses_database_price_and_queues_confirmation(): void
    {
        Queue::fake();
        $customer = Customer::query()->create(['name' => 'Thomas', 'email' => 'thomas@example.com']);
        $product = $this->product();

        $response = $this->postJson('/api/orders', [
            'customer_email' => 'THOMAS@EXAMPLE.COM',
            'items' => [['product_id' => $product->id, 'quantity' => 2]],
            'amount_received' => '120.00',
            'grand_total' => '0.01', // Extra client totals must not override server calculations.
        ]);

        $response->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.customer.id', $customer->id)
            ->assertJsonPath('data.subtotal', '100.00')
            ->assertJsonPath('data.tax_amount', '8.00')
            ->assertJsonPath('data.grand_total', '108.00')
            ->assertJsonPath('data.change_amount', '12.00')
            ->assertJsonPath('meta.confirmation_queued', true);

        $this->assertSame(8, $product->fresh()->stock_on_hand);
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_items', 1);
        $this->assertDatabaseCount('customers', 1);
        Queue::assertPushed(SendOrderConfirmationEmail::class, fn ($job) =>
            $job->orderId === $response->json('data.id')
        );
    }

    public function test_new_customer_and_duplicate_products_are_combined(): void
    {
        Queue::fake();
        $product = $this->product();

        $this->postJson('/api/orders', [
            'customer_email' => 'new@example.com',
            'customer_name' => 'New Customer',
            'items' => [
                ['product_id' => $product->id, 'quantity' => 1],
                ['product_id' => $product->id, 'quantity' => 2],
            ],
        ])->assertCreated()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.quantity', 3)
            ->assertJsonPath('data.grand_total', '162.00')
            ->assertJsonPath('data.amount_received', null);

        $this->assertDatabaseHas('customers', ['email' => 'new@example.com']);
        $this->assertSame(7, $product->fresh()->stock_on_hand);
    }

    public function test_insufficient_combined_stock_rolls_back_entire_order(): void
    {
        Queue::fake();
        $available = $this->product(10, 'AVAILABLE');
        $limited = $this->product(2, 'LIMITED');

        $this->postJson('/api/orders', [
            'customer_email' => 'new@example.com',
            'customer_name' => 'New Customer',
            'items' => [
                ['product_id' => $available->id, 'quantity' => 1],
                ['product_id' => $limited->id, 'quantity' => 1],
                ['product_id' => $limited->id, 'quantity' => 2],
            ],
        ])->assertStatus(409)
            ->assertJsonPath('success', false)
            ->assertJsonStructure(['errors' => ['items']]);

        $this->assertSame(10, $available->fresh()->stock_on_hand);
        $this->assertSame(2, $limited->fresh()->stock_on_hand);
        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('order_items', 0);
        $this->assertDatabaseCount('customers', 0);
        Queue::assertNothingPushed();
    }

    public function test_missing_new_customer_name_and_underpayment_are_rejected(): void
    {
        Queue::fake();
        $product = $this->product();

        $payload = [
            'customer_email' => 'new@example.com',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ];

        $this->postJson('/api/orders', $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('customer_name');

        $this->postJson('/api/orders', array_merge($payload, [
            'customer_name' => 'New',
            'amount_received' => '1.00',
        ]))->assertUnprocessable()->assertJsonValidationErrors('amount_received');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('customers', 0);
        $this->assertSame(10, $product->fresh()->stock_on_hand);
        Queue::assertNothingPushed();
    }

    public function test_validation_and_resource_not_found_use_the_response_envelope(): void
    {
        $this->postJson('/api/orders', ['customer_email' => 'not-an-email', 'items' => []])
            ->assertUnprocessable()
            ->assertJsonPath('success', false)
            ->assertJsonValidationErrors(['customer_email', 'items']);

        $this->getJson('/api/orders/9999999')->assertNotFound()
            ->assertJsonPath('success', false)
            ->assertJsonPath('data', null);

        $this->getJson('/api/health')->assertOk()
            ->assertJsonPath('success', true);

        $this->getJson('/api/does-not-exist')->assertNotFound()
            ->assertJsonPath('success', false);

        $this->getJson('/api/customers/lookup?email=new@example.com')->assertOk()
            ->assertJsonPath('data', null);
    }

    public function test_customer_lookup_history_and_order_detail(): void
    {
        Queue::fake();
        $product = $this->product();
        $payload = [
            'customer_email' => 'customer@example.com',
            'customer_name' => 'Customer',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ];

        $first = $this->postJson('/api/orders', $payload)->assertCreated()->json('data.id');
        $other = $this->postJson('/api/orders', array_merge($payload, [
            'customer_email' => 'other@example.com',
        ]))->assertCreated()->json('data.id');

        $this->getJson('/api/customers/lookup?email=customer@example.com')->assertOk()
            ->assertJsonPath('data.email', 'customer@example.com');

        $this->getJson('/api/orders/history?email=customer@example.com&per_page=1')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $first)
            ->assertJsonPath('meta.pagination.total', 1)
            ->assertJsonPath('meta.customer.email', 'customer@example.com');

        $this->getJson('/api/orders/'.$other)->assertOk()
            ->assertJsonPath('data.customer.email', 'other@example.com');

        $this->getJson('/api/orders/history?email=missing@example.com')->assertNotFound();
        $this->getJson('/api/orders?email=customer@example.com')->assertOk()
            ->assertJsonPath('data.0.id', $first);
    }

    public function test_low_stock_uses_strict_threshold_and_supports_search(): void
    {
        config(['inventory.low_stock_threshold' => 10]);
        $low = $this->product(9, 'LOW');
        $this->product(10, 'BOUNDARY');
        $this->product(0, 'OUT');

        $this->getJson('/api/products/low-stock')->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.inventory.low_stock_threshold', 10)
            ->assertJsonPath('meta.inventory.out_of_stock_products', 1)
            ->assertJsonPath('data.0.is_low_stock', true);

        $this->getJson('/api/products?search=LOW')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $low->id);
    }

    public function test_confirmation_job_sends_order_mail_to_customer(): void
    {
        Queue::fake();
        Mail::fake();
        $product = $this->product();

        $id = $this->postJson('/api/orders', [
            'customer_email' => 'mail@example.com',
            'customer_name' => 'Mail Customer',
            'items' => [['product_id' => $product->id, 'quantity' => 1]],
        ])->assertCreated()->json('data.id');

        (new SendOrderConfirmationEmail($id))->handle();

        Mail::assertSent(OrderConfirmationMail::class, fn ($mail) =>
            $mail->hasTo('mail@example.com') && $mail->order->id === $id
        );
    }
}

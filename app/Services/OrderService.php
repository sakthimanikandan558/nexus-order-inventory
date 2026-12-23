<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Jobs\SendOrderConfirmationEmail;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class OrderService
{
    public function __construct(
        private readonly CustomerService $customers,
        private readonly OrderCalculator $calculator,
    ) {
    }

    /**
     * @return array{order: Order, confirmation_queued: bool}
     */
    public function create(array $data): array
    {
        $quantities = $this->mergeQuantities($data['items']);

        $order = DB::transaction(function () use ($data, $quantities): Order {
            // Every counter locks the same products in ascending ID order.
            // Stock is read only AFTER the lock is acquired.
            $products = Product::query()
                ->whereIn('id', array_keys($quantities))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $missing = [];
            $stockErrors = [];

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                if ($product === null) {
                    $missing[] = "Product {$productId} no longer exists.";
                    continue;
                }

                if ($product->stock_on_hand < $quantity) {
                    $stockErrors[] = "{$product->name}: requested {$quantity}, available {$product->stock_on_hand}.";
                }
            }

            if ($missing !== []) {
                throw ValidationException::withMessages(['items' => $missing]);
            }

            if ($stockErrors !== []) {
                throw new InsufficientStockException($stockErrors);
            }

            $items = [];

            foreach ($quantities as $productId => $quantity) {
                $product = $products->get($productId);

                $items[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'unit_price' => (string) $product->unit_price,
                    'tax_percentage' => (string) $product->tax_percentage,
                ];
            }

            $bill = $this->calculator->calculate(
                $items,
                $data['amount_received'] ?? null,
            );

            $customer = $this->customers->resolve(
                $data['customer_email'],
                $data['customer_name'] ?? null,
            );

            $order = Order::query()->create([
                'customer_id' => $customer->id,
                'order_number' => 'ORD-'.Str::ulid(),
                'subtotal' => $bill['subtotal'],
                'tax_amount' => $bill['tax_amount'],
                'grand_total' => $bill['grand_total'],
                'amount_received' => $bill['amount_received'],
                'change_amount' => $bill['change_amount'],
            ]);

            $order->items()->createMany($bill['lines']);

            foreach ($quantities as $productId => $quantity) {
                $products->get($productId)->decrement('stock_on_hand', $quantity);
            }

            return $order->load(['customer', 'items.product']);
        }, attempts: 3);

        // Do not dispatch inside a retried transaction, or before an order is committed.
        // On queue enqueue failure, keep the successful order and report the email problem.
        $queued = true;

        try {
            SendOrderConfirmationEmail::dispatch($order->id)->afterCommit();
        } catch (Throwable $exception) {
            $queued = false;
            report($exception);
        }

        return ['order' => $order, 'confirmation_queued' => $queued];
    }

    public function history(array $filters): array
    {
        $customer = $this->customers->findByEmail($filters['email']);

        if ($customer === null) {
            abort(404, 'Customer not found.');
        }

        $orders = $customer->orders()
            ->with(['customer', 'items.product'])
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(perPage: (int) ($filters['per_page'] ?? 20));

        return ['customer' => $customer, 'orders' => $orders];
    }

    public function find(Order $order): Order
    {
        return $order->load(['customer', 'items.product']);
    }

    private function mergeQuantities(array $items): array
    {
        if ($items === [] || count($items) > 100) {
            throw ValidationException::withMessages([
                'items' => ['An order must contain between 1 and 100 product lines.'],
            ]);
        }

        $quantities = [];

        foreach ($items as $item) {
            $id = (int) $item['product_id'];
            $quantity = (int) $item['quantity'];

            if ($id < 1 || $quantity < 1 || $quantity > 1_000_000) {
                throw ValidationException::withMessages([
                    'items' => ['Every item must contain a valid product ID and positive quantity.'],
                ]);
            }

            $quantities[$id] = ($quantities[$id] ?? 0) + $quantity;

            if ($quantities[$id] > 1_000_000) {
                throw ValidationException::withMessages([
                    'items' => ['Combined quantity for a product cannot exceed 1,000,000.'],
                ]);
            }
        }

        ksort($quantities, SORT_NUMERIC);

        return $quantities;
    }
}

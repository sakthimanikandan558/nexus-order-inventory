<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Pagination\LengthAwarePaginator;

class InventoryService
{
    /**
     * Retrieve products with search, stock filters and pagination.
     */
    public function products(
        array $filters,
        bool $lowStockOnly = false
    ): LengthAwarePaginator {
        $query = Product::query();

        $search = trim($filters['search'] ?? '');

        // Search by product name or code.
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->whereLike('name', "%{$search}%")
                    ->orWhereLike('code', "%{$search}%");
            });
        }

        // Products below the configured low-stock threshold.
        if ($lowStockOnly) {
            $query->lowStock()
                ->orderBy('stock_on_hand');
        }

        // Products with zero available stock.
        if ($filters['out_of_stock'] ?? false) {
            $query->where('stock_on_hand', 0);
        }

        // Exclude products with zero available stock.
        if ($filters['available_only'] ?? false) {
            $query->where('stock_on_hand', '>', 0);
        }

        return $query
            ->orderBy('name')
            ->orderBy('id')
            ->paginate(
                perPage: (int) ($filters['per_page'] ?? 20)
            );
    }

    /**
     * Retrieve the configured low-stock threshold.
     */
    public function threshold(): int
    {
        return (int) config('inventory.low_stock_threshold', 10);
    }

    /**
     * Retrieve inventory summary counts.
     */
    public function summary(): array
    {
        $result = Product::query()
            ->selectRaw(
                'COUNT(*) AS total_products'
            )
            ->selectRaw(
                'COUNT(CASE WHEN stock_on_hand < ?
                    THEN 1 END) AS low_stock_products',
                [$this->threshold()]
            )
            ->selectRaw(
                'COUNT(CASE WHEN stock_on_hand = 0
                    THEN 1 END) AS out_of_stock_products'
            )
            ->selectRaw(
                'COUNT(CASE WHEN stock_on_hand > 0
                    AND stock_on_hand < ?
                    THEN 1 END) AS available_low_stock_products',
                [$this->threshold()]
            )
            ->first();

        return [
            'low_stock_threshold' => $this->threshold(),
            'total_products' => (int) $result->total_products,
            'low_stock_products' => (int) $result->low_stock_products,
            'available_low_stock_products' =>
                (int) $result->available_low_stock_products,
            'out_of_stock_products' =>
                (int) $result->out_of_stock_products,
        ];
    }
}

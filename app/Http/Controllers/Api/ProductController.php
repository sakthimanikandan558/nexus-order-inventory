<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ProductIndexRequest;
use App\Http\Resources\ProductResource;
use App\Services\InventoryService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(private readonly InventoryService $inventory)
    {
    }

    public function index(ProductIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated(
            paginator: $this->inventory->products($request->validated()),
            resource: ProductResource::class,
            message: 'Products retrieved successfully.',
            meta: ['inventory' => $this->inventory->summary()],
        );
    }

    public function lowStock(ProductIndexRequest $request): JsonResponse
    {
        return ApiResponse::paginated(
            paginator: $this->inventory->products($request->validated(), lowStockOnly: true),
            resource: ProductResource::class,
            message: 'Low-stock products retrieved successfully.',
            meta: ['inventory' => $this->inventory->summary()],
        );
    }
}

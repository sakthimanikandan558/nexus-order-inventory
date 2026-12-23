<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\OrderHistoryRequest;
use App\Http\Requests\StoreOrderRequest;
use App\Http\Resources\CustomerResource;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class OrderController extends Controller
{
    public function __construct(private readonly OrderService $orders)
    {
    }

    public function store(StoreOrderRequest $request): JsonResponse
    {
        $result = $this->orders->create($request->validated());

        return ApiResponse::success(
            data: OrderResource::make($result['order'])->resolve($request),
            message: 'Order created successfully.',
            status: 201,
            meta: ['confirmation_queued' => $result['confirmation_queued']],
        );
    }

    public function history(OrderHistoryRequest $request): JsonResponse
    {
        $result = $this->orders->history($request->validated());

        return ApiResponse::paginated(
            paginator: $result['orders'],
            resource: OrderResource::class,
            message: 'Order history retrieved successfully.',
            meta: ['customer' => CustomerResource::make($result['customer'])->resolve($request)],
        );
    }

    public function show(Order $order): JsonResponse
    {
        return ApiResponse::success(
            data: OrderResource::make($this->orders->find($order))->resolve(),
            message: 'Order retrieved successfully.',
        );
    }
}

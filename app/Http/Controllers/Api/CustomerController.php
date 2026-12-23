<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerLookupRequest;
use App\Http\Resources\CustomerResource;
use App\Services\CustomerService;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

class CustomerController extends Controller
{
    public function __construct(private readonly CustomerService $customers)
    {
    }

    public function lookup(CustomerLookupRequest $request): JsonResponse
    {
        $customer = $this->customers->findByEmail($request->validated('email'));

        return ApiResponse::success(
            data: $customer ? CustomerResource::make($customer)->resolve($request) : null,
            message: $customer ? 'Customer found.' : 'New customer. Please enter a name.',
        );
    }
}

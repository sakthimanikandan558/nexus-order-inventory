<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerService
{
    public function findByEmail(string $email): ?Customer
    {
        return Customer::query()->where('email', Str::lower(trim($email)))->first();
    }

    public function resolve(string $email, ?string $name): Customer
    {
        $email = Str::lower(trim($email));
        $customer = $this->findByEmail($email);

        if ($customer !== null) {
            return $customer;
        }

        if ($name === null || trim($name) === '') {
            throw ValidationException::withMessages([
                'customer_name' => ['Customer name is required for a new customer.'],
            ]);
        }

        // The unique email index and Laravel's firstOrCreate handle concurrent creation.
        return Customer::query()->firstOrCreate(
            ['email' => $email],
            ['name' => trim($name)],
        );
    }
}

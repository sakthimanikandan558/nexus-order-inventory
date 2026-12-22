<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    public function run(): void
    {
        $customers = [
            [
                'name' => 'Thomas',
                'email' => 'thomas@example.com',
            ],
            [
                'name' => 'Arun Kumar',
                'email' => 'arun@example.com',
            ],
            [
                'name' => 'Priya Rajan',
                'email' => 'priya@example.com',
            ],
            [
                'name' => 'John Mathew',
                'email' => 'john@example.com',
            ],
        ];

        foreach ($customers as $customer) {
            if (! Customer::where('email', $customer['email'])->exists()) {
                Customer::factory()->create($customer);
            }
        }
    }
}
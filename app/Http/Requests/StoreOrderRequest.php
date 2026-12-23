<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('customer_email'))) {
            $this->merge(['customer_email' => Str::lower(trim($this->input('customer_email')))]);
        }

        if (is_string($this->input('customer_name'))) {
            $this->merge(['customer_name' => trim($this->input('customer_name'))]);
        }
    }

    public function rules(): array
    {
        return [
            'customer_email' => ['required', 'string', 'email', 'max:255'],
            // The service requires a name only if it needs to create a new customer.
            'customer_name' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'list', 'min:1', 'max:100'],
            'items.*' => ['required', 'array:product_id,quantity'],
            'items.*.product_id' => ['required', 'integer', 'min:1', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            // Optional counter payment, default null when absent.
            'amount_received' => ['nullable', 'numeric', 'regex:/^[0-9]{1,12}(?:\.[0-9]{1,2})?$/D'],
        ];
    }
}

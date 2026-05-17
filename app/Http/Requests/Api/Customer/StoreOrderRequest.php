<?php

namespace App\Http\Requests\Api\Customer;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'restaurant_id' => ['required', 'integer', 'exists:restaurants,id'],
            'restaurant_branch_id' => [
                'required',
                'integer',
                Rule::exists('restaurant_branches', 'id')->where('restaurant_id', $this->integer('restaurant_id')),
            ],
            'client_name' => ['nullable', 'string', 'max:255'],
            'delivery_address' => ['required', 'string', 'max:500'],
            'delivery_latitude' => ['required', 'string', 'max:50'],
            'delivery_longitude' => ['required', 'string', 'max:50'],
            'order_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_type' => ['nullable', 'string', 'in:cash,online'],
        ];
    }
}

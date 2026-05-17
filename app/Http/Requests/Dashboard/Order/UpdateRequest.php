<?php

namespace App\Http\Requests\Dashboard\Order;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client_phone' => ['required', 'string', 'max:20'],
            'client_name' => ['nullable', 'string', 'max:255'],
            'delivery_address' => ['nullable', 'string', 'max:500'],
            'delivery_latitude' => ['nullable', 'string', 'max:50'],
            'delivery_longitude' => ['nullable', 'string', 'max:50'],
            'restaurant_id' => ['required', 'exists:restaurants,id'],
            'restaurant_branch_id' => ['required', 'exists:restaurant_branches,id'],
            'delivery_id' => ['nullable', 'exists:deliveries,id'],
            'status' => ['required', Rule::in(['pending', 'accepted', 'rejected', 'delivered', 'cancelled'])],
            'payment_type' => ['required', Rule::in(['cash', 'online'])],
            'order_amount' => ['required_if:payment_type,cash', 'nullable', 'numeric', 'min:0'],
        ];
    }
}

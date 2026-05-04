<?php

namespace App\Http\Requests\Dashboard\Delivery;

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
        /** @var \App\Models\Delivery $delivery */
        $delivery = $this->route('delivery');
        $userId = $delivery?->user_id;

        return [
            // User data
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('users', 'phone')->ignore($userId),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required_with:password'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
            'is_verified' => ['sometimes', 'boolean'],
            'wallet_visible' => ['sometimes', 'boolean'],
            'delivery_fee_per_order' => ['nullable', 'numeric', 'min:0'],

            // Delivery data
            'restaurant_id' => ['nullable', 'exists:restaurants,id'],
            'branch_id' => ['nullable', 'exists:restaurant_branches,id'],
            'vehicle_type' => ['required', 'string', 'max:255'],
            'vehicle_number' => ['required', 'string', 'max:255'],
            'wallet_balance' => ['nullable', 'numeric', 'min:0'],
            'status' => ['nullable', 'in:available,busy,on_break'],
            'is_online' => ['sometimes', 'boolean'],

            // Identity & sponsorship
            'national_id' => ['nullable', 'string', 'max:255'],
            'national_exp_date' => ['nullable', 'date'],
            'nationality' => ['nullable', 'string', 'max:255'],
            'type' => ['nullable', 'in:sponsor,freelancer,3pl'],
            'sponsor_name' => ['nullable', 'string', 'max:255'],
        ];
    }
}

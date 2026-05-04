<?php

namespace App\Http\Requests\Dashboard\Delivery;

use Illuminate\Foundation\Http\FormRequest;

class StoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // User data
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'password_confirmation' => ['required_with:password'],
            'image' => ['nullable', 'image', 'max:2048'],
            'is_active' => ['sometimes', 'boolean'],
            'is_verified' => ['sometimes', 'boolean'],

            // Delivery data
            'restaurant_id' => ['nullable', 'exists:restaurants,id'],
            'branch_id' => ['nullable', 'exists:restaurant_branches,id'],
            'vehicle_type' => ['required', 'string', 'max:255'],
            'vehicle_number' => ['required', 'string', 'max:255'],
            'delivery_fee_per_order' => ['nullable', 'numeric', 'min:0'],
            'wallet_balance' => ['nullable', 'numeric', 'min:0'],
            'wallet_visible' => ['sometimes', 'boolean'],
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

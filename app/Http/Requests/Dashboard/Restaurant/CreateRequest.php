<?php

namespace App\Http\Requests\Dashboard\Restaurant;

use Illuminate\Foundation\Http\FormRequest;

class CreateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name.ar' => 'required|string|max:255',
            'name.en' => 'required|string|max:255',
            'image' => ['required', 'image', 'mimes:jpeg,png,jpg,gif,svg,webp', 'max:2048'],
            'is_active' => 'boolean',
            'branches' => 'required|array|min:1',
            'branches.*.name' => 'required|array',
            'branches.*.name.ar' => 'required|string|max:255',
            'branches.*.name.en' => 'required|string|max:255',
            'branches.*.phone' => 'nullable|string|max:255',
            'branches.*.address' => 'required|string|max:255',
            'branches.*.latitude' => 'required|string|max:255',
            'branches.*.longitude' => 'required|string|max:255',
            'branches.*.is_active' => 'boolean',

            // Restaurant admin (manager) fields
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'admin_phone' => ['required', 'string', 'max:20', 'unique:users,phone'],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
            'admin_password_confirmation' => ['required_with:admin_password'],
        ];
    }
}

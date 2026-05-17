<?php

namespace App\Http\Requests\Dashboard\Restaurant;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRequest extends FormRequest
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
        $adminId = $this->input('admin_id');

        return [
            'name.ar' => 'required|string|max:255',
            'name.en' => 'required|string|max:255',
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,svg,webp', 'max:2048'],
            'is_active' => 'boolean',

            'branches' => 'required|array|min:1',
            'branches.*.id' => 'nullable|integer|exists:restaurant_branches,id',
            'branches.*.name' => 'required|array',
            'branches.*.name.ar' => 'required|string|max:255',
            'branches.*.name.en' => 'required|string|max:255',
            'branches.*.phone' => 'nullable|string|max:255',
            'branches.*.address' => 'required|string|max:255',
            'branches.*.latitude' => 'required|string|max:255',
            'branches.*.longitude' => 'required|string|max:255',
            'branches.*.is_active' => 'boolean',

            // Restaurant admin (manager) fields
            'admin_id' => 'nullable|integer|exists:users,id',
            'admin_name' => ['nullable', 'string', 'max:255'],
            'admin_email' => [
                'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($adminId),
            ],
            'admin_phone' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('users', 'phone')->ignore($adminId),
            ],
        ];
    }
}

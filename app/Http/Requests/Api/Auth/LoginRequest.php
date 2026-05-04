<?php

namespace App\Http\Requests\Api\Auth;

use App\Http\Requests\Api\Concerns\NormalizesSaudiPhoneInput;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    use NormalizesSaudiPhoneInput;

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        return [
            'phone' => 'required|string|max:255|exists:users,phone',
            'password' => 'required|string|max:255',
        ];
    }
}

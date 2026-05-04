<?php

namespace App\Http\Requests\Api\Auth;

use App\Http\Requests\Api\Concerns\NormalizesSaudiPhoneInput;
use Illuminate\Foundation\Http\FormRequest;

class EditProfileRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email,'.$this->user()->id],
            'phone' => ['required', 'string', 'max:20', 'unique:users,phone,'.$this->user()->id],
            'image' => ['nullable', 'image', 'max:2048'],
        ];
    }
}

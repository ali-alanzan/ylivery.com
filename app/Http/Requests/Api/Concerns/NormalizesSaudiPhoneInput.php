<?php

namespace App\Http\Requests\Api\Concerns;

trait NormalizesSaudiPhoneInput
{
    protected function prepareForValidation(): void
    {
        if ($this->has('phone')) {
            $phone = (string) $this->input('phone');
            $digits = preg_replace('/\D+/', '', $phone);
            if (str_starts_with($digits, '05')) {
                $digits = substr($digits, 2);
            }
            $this->merge([
                'phone' => '05'.$digits,
            ]);
        }
    }
}

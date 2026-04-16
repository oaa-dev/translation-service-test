<?php

declare(strict_types=1);

namespace App\Http\Requests\Locale;

use Illuminate\Foundation\Http\FormRequest;

class StoreLocaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60', 'unique:locales,name'],
            'code' => ['required', 'string', 'max:10', 'unique:locales,code'],
            'is_active' => ['boolean'],
        ];
    }
}

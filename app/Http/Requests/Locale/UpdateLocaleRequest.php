<?php

declare(strict_types=1);

namespace App\Http\Requests\Locale;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateLocaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('locale');

        return [
            'name' => ['sometimes', 'string', 'max:60', Rule::unique('locales', 'name')->ignore($id)],
            'code' => ['sometimes', 'string', 'max:10', Rule::unique('locales', 'code')->ignore($id)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

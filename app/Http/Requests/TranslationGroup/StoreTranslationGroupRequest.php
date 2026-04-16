<?php

declare(strict_types=1);

namespace App\Http\Requests\TranslationGroup;

use App\Enums\TagTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class StoreTranslationGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'keys' => ['required', 'string', 'max:255', 'unique:translation_groups,keys'],
            'tag' => ['required', new Enum(TagTypeEnum::class)],
            'is_active' => ['boolean'],
        ];
    }
}

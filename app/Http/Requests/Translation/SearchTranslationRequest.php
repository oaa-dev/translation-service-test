<?php

declare(strict_types=1);

namespace App\Http\Requests\Translation;

use App\Enums\TagTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class SearchTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tag' => ['sometimes', new Enum(TagTypeEnum::class)],
            'key' => ['sometimes', 'string', 'max:255'],
            'content' => ['sometimes', 'string', 'max:500'],
            'locale_id' => ['sometimes', 'integer', 'exists:locales,id'],
            'translation_group_id' => ['sometimes', 'integer', 'exists:translation_groups,id'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}

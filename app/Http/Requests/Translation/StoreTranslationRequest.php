<?php

declare(strict_types=1);

namespace App\Http\Requests\Translation;

use App\Enums\TagTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'locale_id' => ['required', 'integer', 'exists:locales,id'],
            'translation_group_id' => [
                'required',
                'integer',
                'exists:translation_groups,id',
                Rule::unique('translations')->where(function ($query) {
                    return $query->where('locale_id', $this->input('locale_id'));
                }),
            ],
            'tag' => ['required', new Enum(TagTypeEnum::class)],
            'content' => ['required', 'string'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'translation_group_id.unique' => 'A translation for this locale and group already exists.',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\Translation;

use App\Enums\TagTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateTranslationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('translation');

        return [
            'locale_id' => ['sometimes', 'integer', 'exists:locales,id'],
            'translation_group_id' => [
                'sometimes',
                'integer',
                'exists:translation_groups,id',
                Rule::unique('translations')->where(function ($query) {
                    return $query->where('locale_id', $this->input('locale_id', $this->route('translation')));
                })->ignore($id),
            ],
            'tag' => ['sometimes', new Enum(TagTypeEnum::class)],
            'content' => ['sometimes', 'string'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests\TranslationGroup;

use App\Enums\TagTypeEnum;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateTranslationGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $id = $this->route('translation_group');

        return [
            'keys' => ['sometimes', 'string', 'max:255', Rule::unique('translation_groups', 'keys')->ignore($id)],
            'tag' => ['sometimes', new Enum(TagTypeEnum::class)],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

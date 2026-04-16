<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TranslationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'locale_id' => $this->locale_id,
            'translation_group_id' => $this->translation_group_id,
            'tag' => $this->tag,
            'content' => $this->content,
            'is_active' => $this->is_active,
            'locale' => new LocaleResource($this->whenLoaded('locale')),
            'group' => new TranslationGroupResource($this->whenLoaded('group')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TagTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Translation extends Model
{
    use HasFactory;

    protected $fillable = [
        'locale_id',
        'translation_group_id',
        'tag',
        'content',
        'is_active',
    ];

    protected $casts = [
        'tag' => TagTypeEnum::class,
        'is_active' => 'boolean',
    ];

    public function locale(): BelongsTo
    {
        return $this->belongsTo(Locale::class, 'locale_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(TranslationGroup::class, 'translation_group_id');
    }
}

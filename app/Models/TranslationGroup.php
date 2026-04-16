<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TagTypeEnum;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TranslationGroup extends Model
{
    use HasFactory;

    protected $fillable = [
        'keys',
        'tag',
        'is_active',
    ];

    protected $casts = [
        'tag' => TagTypeEnum::class,
        'is_active' => 'boolean',
    ];

    public function translations(): HasMany
    {
        return $this->hasMany(Translation::class, 'translation_group_id');
    }
}

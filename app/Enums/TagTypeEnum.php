<?php

declare(strict_types=1);

namespace App\Enums;

enum TagTypeEnum: string
{
    case WEB = 'web';
    case MOBILE = 'mobile';
    case DESKTOP = 'desktop';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

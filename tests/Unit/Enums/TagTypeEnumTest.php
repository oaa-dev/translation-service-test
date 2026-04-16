<?php

declare(strict_types=1);

namespace Tests\Unit\Enums;

use App\Enums\TagTypeEnum;
use PHPUnit\Framework\TestCase;

class TagTypeEnumTest extends TestCase
{
    public function test_values_returns_correct_array(): void
    {
        $this->assertSame(['web', 'mobile', 'desktop'], TagTypeEnum::values());
    }

    public function test_all_cases_have_correct_backing_values(): void
    {
        $this->assertSame('web', TagTypeEnum::WEB->value);
        $this->assertSame('mobile', TagTypeEnum::MOBILE->value);
        $this->assertSame('desktop', TagTypeEnum::DESKTOP->value);
    }

    public function test_can_be_created_from_string(): void
    {
        $this->assertSame(TagTypeEnum::WEB, TagTypeEnum::from('web'));
        $this->assertSame(TagTypeEnum::MOBILE, TagTypeEnum::from('mobile'));
        $this->assertSame(TagTypeEnum::DESKTOP, TagTypeEnum::from('desktop'));
    }

    public function test_try_from_returns_null_for_invalid_value(): void
    {
        $this->assertNull(TagTypeEnum::tryFrom('invalid'));
    }
}

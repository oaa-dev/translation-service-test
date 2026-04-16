<?php

declare(strict_types=1);

use App\Enums\TagTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->enum('tag', TagTypeEnum::values())
                ->default(TagTypeEnum::WEB->value)
                ->after('translation_group_id');

            $table->index('tag');
            $table->fullText('content');
        });
    }

    public function down(): void
    {
        Schema::table('translations', function (Blueprint $table) {
            $table->dropFullText(['content']);
            $table->dropIndex(['tag']);
            $table->dropColumn('tag');
        });
    }
};

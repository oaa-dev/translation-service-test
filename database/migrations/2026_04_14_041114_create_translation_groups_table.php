<?php

declare(strict_types=1);

use App\Enums\TagTypeEnum;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('translation_groups', function (Blueprint $table) {
            $table->id();
            $table->string('keys', 255)->nullable(false)->unique();
            $table->enum('tag', TagTypeEnum::values())->default(TagTypeEnum::WEB);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            // Indexes
            $table->index('is_active');
            $table->index(['is_active', 'keys']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translation_groups');
    }
};

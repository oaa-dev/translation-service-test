<?php

declare(strict_types=1);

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
        Schema::create('translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('locale_id');
            $table->unsignedBigInteger('translation_group_id');
            $table->longText('content')->nullable(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('locale_id')
                ->references('id')->on('locales')->onDelete('cascade');
            $table->foreign('translation_group_id')
                ->references('id')->on('translation_groups')->onDelete('cascade');

            // Indexes
            $table->unique(['locale_id', 'translation_group_id']);
            $table->index('is_active');
            $table->index(['is_active', 'locale_id']);
            $table->index(['is_active', 'translation_group_id']);
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('translations');
    }
};

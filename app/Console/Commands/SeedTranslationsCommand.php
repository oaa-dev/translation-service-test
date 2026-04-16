<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\TagTypeEnum;
use App\Models\Locale;
use App\Models\Translation;
use App\Models\TranslationGroup;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;

class SeedTranslationsCommand extends Command
{
    protected $signature = 'translations:seed
                            {--count=100000 : Total number of translations to generate}
                            {--chunk=1000   : Chunk size for batch inserts}
                            {--fresh        : Truncate existing data before seeding}';

    protected $description = 'Seed the database with translation records for scalability testing';

    public function handle(): int
    {
        $count = (int) $this->option('count');
        $chunkSize = (int) $this->option('chunk');

        if ($this->option('fresh')) {
            $this->warn('Truncating existing data...');
            Translation::truncate();
            TranslationGroup::truncate();
            Locale::truncate();
        }

        $this->info("Seeding {$count} translations in chunks of {$chunkSize}...");

        $locales = $this->ensureLocalesExist();

        $groupCount = (int) ceil($count / count($locales));
        $this->info("Creating {$groupCount} translation groups...");

        $bar = $this->output->createProgressBar($groupCount);
        $groupIds = collect();

        for ($i = 0; $i < ceil($groupCount / $chunkSize); $i++) {
            $batch = min($chunkSize, $groupCount - ($i * $chunkSize));
            $groups = TranslationGroup::factory($batch)->create();
            $groupIds->push(...$groups->pluck('id'));
            $bar->advance($batch);
        }

        $bar->finish();
        $this->newLine();
        $this->info('Inserting translations...');

        $bar = $this->output->createProgressBar($groupIds->count());

        $groupIds->chunk($chunkSize)->each(function ($chunk) use ($locales, $bar) {
            $rows = [];

            foreach ($chunk as $groupId) {
                foreach ($locales as $locale) {
                    $rows[] = [
                        'locale_id' => $locale->id,
                        'translation_group_id' => $groupId,
                        'tag' => TagTypeEnum::WEB->value,
                        'content' => fake()->sentence(),
                        'is_active' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }
            }

            Translation::insert($rows);
            $bar->advance($chunk->count());
        });

        $bar->finish();
        $this->newLine();

        // Flush export caches so next export reflects new data
        foreach ($locales as $locale) {
            Cache::forget("translations_export_version_{$locale->code}");
        }

        $actual = Translation::count();
        $this->info("Done! {$actual} translations in the database.");

        return self::SUCCESS;
    }

    private function ensureLocalesExist(): Collection
    {
        $defaults = [
            ['name' => 'English', 'code' => 'en', 'is_active' => true],
            ['name' => 'French',  'code' => 'fr', 'is_active' => true],
            ['name' => 'Spanish', 'code' => 'es', 'is_active' => true],
        ];

        foreach ($defaults as $locale) {
            Locale::firstOrCreate(['code' => $locale['code']], $locale);
        }

        return Locale::all();
    }
}

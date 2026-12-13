<?php

namespace App\Console\Commands;

use App\Domain\Content\Actions\ImportVillageContent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('siwapas:import-village-content {photos : Folder with the DESTINASI, FASILITAS, EVENT and UMKM photo folders} {--force : Actually write the records and upload the photos} {--only=* : Only these kinds (destination, facility, poster, product, page, event); the site settings are then left alone}')]
#[Description('List (dry run) or import the managers\' village content and photos into the database')]
class ImportVillageContentCommand extends Command
{
    /**
     * Without --force this only prints what would be written, and where: the database and the media disk
     * are always shown first, because the local .env may point at the shared database.
     */
    public function handle(ImportVillageContent $import): int
    {
        $directory = (string) $this->argument('photos');

        if (! is_dir($directory)) {
            $this->error("Folder \"{$directory}\" tidak ditemukan.");

            return self::FAILURE;
        }

        $connection = DB::connection();
        $config = $connection->getConfig();
        $host = $config['host'] ?? (parse_url((string) ($config['url'] ?? ''), PHP_URL_HOST) ?: '-');

        $this->line('Database : '.$connection->getDriverName().' / '.$connection->getDatabaseName().' @ '.$host);
        $this->line('Disk media: '.config('media-library.disk_name'));

        $plan = $import->plan($directory);
        $only = array_values(array_filter((array) $this->option('only')));

        if ($only !== []) {
            $plan['entries'] = array_values(array_filter($plan['entries'], fn (array $entry): bool => in_array($entry['kind'], $only, true)));
            $plan['unused'] = [];
        }

        $this->table(['Jenis', 'Kunci', 'Judul', 'Foto'], array_map(fn (array $entry): array => [
            $entry['kind'],
            $entry['key'],
            $entry['label'],
            count($entry['photos']),
        ], $plan['entries']));

        if ($plan['unused'] !== []) {
            $this->warn(count($plan['unused']).' foto belum dipasangkan ke data mana pun:');

            foreach ($plan['unused'] as $path) {
                $this->line('  - '.basename(dirname($path)).'/'.basename($path));
            }
        }

        if (! $this->option('force')) {
            $this->info('Dry run: tidak ada yang ditulis. Jalankan dengan --force untuk mengimpor.');

            return self::SUCCESS;
        }

        $import->apply($plan, $only);
        $this->info(count($plan['entries']).' data diimpor.');

        return self::SUCCESS;
    }
}

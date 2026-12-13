<?php

namespace App\Console\Commands;

use App\Domain\Booking\Models\Reservation;
use App\Domain\Catalog\Actions\MoveFacilitiesToResource;
use App\Domain\Catalog\Exceptions\ResourceMoveConflict;
use App\Domain\Catalog\Models\BookableResource;
use Illuminate\Console\Command;

class MergeResourcesCommand extends Command
{
    protected $signature = 'siwapas:merge-resources
        {source : Slug of the resource to empty}
        {target : Slug of the resource that receives its facilities}
        {--force : Execute the move (the default is a dry run that only reports)}';

    protected $description = 'Move all facilities (and their reservations) from one bookable resource to another, e.g. so Half Day and Full Day share one stage';

    public function handle(MoveFacilitiesToResource $move): int
    {
        $source = BookableResource::query()->where('slug', $this->argument('source'))->first();
        $target = BookableResource::query()->where('slug', $this->argument('target'))->first();

        if ($source === null || $target === null || $source->is($target)) {
            $this->error('Both resources must exist and be different.');

            return self::FAILURE;
        }

        $facilities = $source->facilities()->get();
        $ids = array_values($facilities->map(fn ($facility): int => $facility->id)->all());
        $reservations = Reservation::query()->whereIn('facility_id', $ids)->count();

        $this->info("From \"{$source->slug}\" to \"{$target->slug}\": {$facilities->count()} facilities, {$reservations} reservations.");
        $this->table(['id', 'slug'], $facilities->map(fn ($facility): array => [$facility->id, $facility->slug])->all());

        $conflicts = $move->conflicts($ids, $target);

        if ($conflicts !== []) {
            $this->error('Aborted: active reservations would overlap in the target.');
            collect($conflicts)->each(fn (string $line) => $this->line(" - {$line}"));

            return self::FAILURE;
        }

        if (! $this->option('force')) {
            $this->warn('Dry run: nothing changed. Run again with --force to execute.');

            return self::SUCCESS;
        }

        try {
            $moved = $move->handle($ids, $target);
        } catch (ResourceMoveConflict $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $source->update(['is_active' => false]);
        $this->info("Moved {$facilities->count()} facilities and {$moved} reservations; \"{$source->slug}\" is now inactive.");

        return self::SUCCESS;
    }
}

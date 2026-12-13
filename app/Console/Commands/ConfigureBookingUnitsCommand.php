<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ConfigureBookingUnitsCommand extends Command
{
    protected $signature = 'siwapas:configure-booking-units
        {--force : Apply the values (the default is a dry run that only reports)}';

    protected $description = 'One-off: set how each facility is booked (mode, unit, availability check, blocks, window) to the values agreed with the client';

    private const GAZEBO = [
        'booking_mode' => 'form', 'booking_unit' => 'per_block', 'checks_availability' => true, 'requires_activity' => false,
        'block_hours' => 4, 'max_blocks' => 2, 'window_start_hour' => null, 'window_end_hour' => null,
    ];

    private const PACKAGE = [
        'booking_mode' => 'form', 'booking_unit' => 'per_day', 'checks_availability' => false, 'requires_activity' => false,
        'block_hours' => null, 'max_blocks' => null, 'window_start_hour' => null, 'window_end_hour' => null,
    ];

    /**
     * The agreed values per facility slug. The legacy `unit` column is never touched: the code that
     * still runs on the shared database reads it.
     *
     * @return array<string, array<string, bool|int|string|null>>
     */
    public static function plan(): array
    {
        $plan = [];

        foreach (['saung-geulis-1', 'saung-geulis-2', 'saung-geulis-3', 'saung-kecil', 'saung-segitiga', 'saung-bunga'] as $slug) {
            $plan[$slug] = self::GAZEBO;
        }

        $plan['stage-area-half-day'] = [
            'booking_mode' => 'form', 'booking_unit' => 'per_block', 'checks_availability' => true, 'requires_activity' => true,
            // The stage opens earlier than the other facilities. The latest end (23:00) is an assumption
            // until the client confirms it; managers can change the window in the admin panel.
            'block_hours' => 5, 'max_blocks' => 1, 'window_start_hour' => 8, 'window_end_hour' => 23,
        ];
        $plan['stage-area-full-day'] = [
            'booking_mode' => 'form', 'booking_unit' => 'fixed_window', 'checks_availability' => true, 'requires_activity' => true,
            'block_hours' => null, 'max_blocks' => null, 'window_start_hour' => 8, 'window_end_hour' => 18,
        ];

        foreach (['paket-camping-pemula-2', 'paket-camping-pemula-4', 'paket-camping-pemula-6', 'paket-alat-bbq',
            'paket-camping-family-1', 'paket-camping-family-2', 'paket-camping-family-3', 'paket-hiking-pemula'] as $slug) {
            $plan[$slug] = self::PACKAGE;
        }

        $plan['camping-mandiri'] = [...self::PACKAGE, 'booking_unit' => 'per_person'];

        return $plan;
    }

    public function handle(): int
    {
        $plan = self::plan();
        $rows = DB::table('facilities')->whereIn('slug', array_keys($plan))->get()->keyBy('slug');
        $missing = array_values(array_diff(array_keys($plan), $rows->keys()->all()));

        if ($missing !== []) {
            $this->error('Aborted, nothing changed. These facility slugs do not exist: '.implode(', ', $missing));

            return self::FAILURE;
        }

        $changes = [];

        foreach ($plan as $slug => $wanted) {
            $diff = [];

            foreach ($wanted as $column => $value) {
                $current = $rows[$slug]->{$column};

                if ($this->normalise($current) !== $this->normalise($value)) {
                    $diff[$column] = [$current, $value];
                }
            }

            if ($diff !== []) {
                $changes[$slug] = $diff;
            }
        }

        $this->table(['facility', 'changes (before -> after)'], collect($changes)->map(fn (array $diff, string $slug): array => [
            $slug,
            collect($diff)->map(fn (array $pair, string $column): string => "{$column}: {$this->show($pair[0], is_bool($pair[1]))} -> {$this->show($pair[1], false)}")->implode("\n"),
        ])->values()->all());

        $this->info(count($changes).' of '.count($plan).' facilities would change; '.(count($plan) - count($changes)).' already match.');

        if ($changes === []) {
            return self::SUCCESS;
        }

        if (! $this->option('force')) {
            $this->warn('Dry run: nothing changed. Run again with --force to apply.');

            return self::SUCCESS;
        }

        DB::transaction(function () use ($changes, $rows): void {
            foreach ($changes as $slug => $diff) {
                DB::table('facilities')->where('id', $rows[$slug]->id)->update([
                    ...collect($diff)->map(fn (array $pair): mixed => $pair[1])->all(),
                    'updated_at' => now(),
                ]);
            }
        });

        $this->info('Applied.');

        return self::SUCCESS;
    }

    private function normalise(mixed $value): mixed
    {
        return is_bool($value) ? (int) $value : (is_numeric($value) ? (int) $value : $value);
    }

    private function show(mixed $value, bool $asBool): string
    {
        return match (true) {
            $asBool && $value !== null => (bool) $value ? 'true' : 'false',
            $value === null => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            default => (string) $value,
        };
    }
}

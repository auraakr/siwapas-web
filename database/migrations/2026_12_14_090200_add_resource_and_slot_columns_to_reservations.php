<?php

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Expand step: new columns only, check_in and check_out stay. Older whole-day reservations get the
 * same range as a start and an end (midnight to midnight, Asia/Jakarta, stored in UTC), so every
 * reservation can be compared by time. Day boundaries are worked out in PHP, not SQL.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->foreignId('resource_id')->nullable()->constrained('bookable_resources')->nullOnDelete();
            $table->boolean('holds_slot')->default(true);
            $table->boolean('is_all_day')->default(false);
            $table->string('activity', 120)->nullable();

            $table->index(['resource_id', 'starts_at', 'ends_at']);
        });

        $timezone = (string) config('siwapas.display_timezone');

        DB::table('reservations')->whereNull('starts_at')->orderBy('id')->chunkById(200, function ($reservations) use ($timezone): void {
            foreach ($reservations as $reservation) {
                $start = CarbonImmutable::parse(substr((string) $reservation->check_in, 0, 10), $timezone)->startOfDay();
                $end = CarbonImmutable::parse(substr((string) $reservation->check_out, 0, 10), $timezone)->startOfDay();

                DB::table('reservations')->where('id', $reservation->id)->update([
                    'starts_at' => $start->utc()->format('Y-m-d H:i:s'),
                    'ends_at' => $end->utc()->format('Y-m-d H:i:s'),
                    'is_all_day' => true,
                ]);
            }
        });

        foreach (DB::table('facilities')->whereNotNull('resource_id')->get(['id', 'resource_id']) as $facility) {
            DB::table('reservations')->where('facility_id', $facility->id)->update(['resource_id' => $facility->resource_id]);
        }
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex(['resource_id', 'starts_at', 'ends_at']);
            $table->dropConstrainedForeignId('resource_id');
            $table->dropColumn(['holds_slot', 'is_all_day', 'activity']);
        });
    }
};

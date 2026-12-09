<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dateTime('starts_at')->nullable()->after('check_out');
            $table->dateTime('ends_at')->nullable()->after('starts_at');

            $table->index(['facility_id', 'starts_at', 'ends_at']);
        });

        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        // Whole-day rentals keep the date-range constraint; block rentals get a time-range one.
        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_no_overlap');
        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_no_overlap
            EXCLUDE USING gist (facility_id WITH =, daterange(check_in, check_out) WITH &&)
            WHERE (is_active AND starts_at IS NULL)
        SQL);

        DB::statement('ALTER TABLE reservations ADD CONSTRAINT reservations_ends_after_starts CHECK (ends_at IS NULL OR ends_at > starts_at)');
        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_no_block_overlap
            EXCLUDE USING gist (facility_id WITH =, tsrange(starts_at, ends_at) WITH &&)
            WHERE (is_active AND starts_at IS NOT NULL)
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_no_block_overlap');
            DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_ends_after_starts');
            DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_no_overlap');
            DB::statement(<<<'SQL'
                ALTER TABLE reservations
                ADD CONSTRAINT reservations_no_overlap
                EXCLUDE USING gist (facility_id WITH =, daterange(check_in, check_out) WITH &&)
                WHERE (is_active)
            SQL);
        }

        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex(['facility_id', 'starts_at', 'ends_at']);
            $table->dropColumn(['starts_at', 'ends_at']);
        });
    }
};

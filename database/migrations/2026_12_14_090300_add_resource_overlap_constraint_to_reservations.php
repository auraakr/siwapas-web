<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PostgreSQL only (MySQL and SQLite rely on the row lock and the overlap query in the booking
 * actions). Reservations that do not hold a slot (holds_slot = false: camping, BBQ, hiking, ...) are
 * never checked. The two older constraints are recreated with that extra condition, and a new one
 * stops two active reservations of the same resource from overlapping in time.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_no_overlap');
        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_no_block_overlap');

        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_no_overlap
            EXCLUDE USING gist (facility_id WITH =, daterange(check_in, check_out) WITH &&)
            WHERE (is_active AND holds_slot AND starts_at IS NULL)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_no_block_overlap
            EXCLUDE USING gist (facility_id WITH =, tsrange(starts_at, ends_at) WITH &&)
            WHERE (is_active AND holds_slot AND starts_at IS NOT NULL)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_no_resource_overlap
            EXCLUDE USING gist (resource_id WITH =, tsrange(starts_at, ends_at) WITH &&)
            WHERE (is_active AND holds_slot AND resource_id IS NOT NULL AND starts_at IS NOT NULL)
        SQL);
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_no_resource_overlap');
        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_no_block_overlap');
        DB::statement('ALTER TABLE reservations DROP CONSTRAINT IF EXISTS reservations_no_overlap');

        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_no_overlap
            EXCLUDE USING gist (facility_id WITH =, daterange(check_in, check_out) WITH &&)
            WHERE (is_active AND starts_at IS NULL)
        SQL);

        DB::statement(<<<'SQL'
            ALTER TABLE reservations
            ADD CONSTRAINT reservations_no_block_overlap
            EXCLUDE USING gist (facility_id WITH =, tsrange(starts_at, ends_at) WITH &&)
            WHERE (is_active AND starts_at IS NOT NULL)
        SQL);
    }
};

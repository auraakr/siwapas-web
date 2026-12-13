<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Expand step: new columns only. The old facilities.unit stays and is kept in step by the model.
 * Every facility gets a resource of its own, so nothing changes until the managers let several
 * facilities share one (for example the two Stage Area packages).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->foreignId('resource_id')->nullable()->constrained('bookable_resources')->nullOnDelete();
            $table->string('booking_unit', 20)->default('per_day');
            $table->boolean('checks_availability')->default(true);
            $table->boolean('requires_activity')->default(false);
            $table->unsignedSmallInteger('block_hours')->nullable();
            $table->unsignedSmallInteger('max_blocks')->nullable();
            $table->unsignedSmallInteger('window_start_hour')->nullable();
            $table->unsignedSmallInteger('window_end_hour')->nullable();
        });

        DB::table('facilities')->where('unit', 'block')->update(['booking_unit' => 'per_block']);

        foreach (DB::table('facilities')->orderBy('id')->get(['id', 'slug', 'name']) as $facility) {
            $resourceId = DB::table('bookable_resources')->insertGetId([
                'slug' => $facility->slug,
                'name' => $facility->name,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('facilities')->where('id', $facility->id)->update(['resource_id' => $resourceId]);
        }
    }

    public function down(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->dropConstrainedForeignId('resource_id');
            $table->dropColumn(['booking_unit', 'checks_availability', 'requires_activity', 'block_hours', 'max_blocks', 'window_start_hour', 'window_end_hour']);
        });
    }
};

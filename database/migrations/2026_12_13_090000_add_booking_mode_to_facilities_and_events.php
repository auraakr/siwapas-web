<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->string('booking_mode', 20)->default('form')->after('contact_only');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->string('booking_mode', 20)->default('whatsapp')->after('status');
        });

        // The old "contact only" flag becomes the WhatsApp mode.
        DB::table('facilities')->where('contact_only', true)->update(['booking_mode' => 'whatsapp']);

        Schema::table('facilities', function (Blueprint $table) {
            $table->dropColumn('contact_only');
        });
    }

    public function down(): void
    {
        Schema::table('facilities', function (Blueprint $table) {
            $table->boolean('contact_only')->default(false)->after('is_active');
        });

        DB::table('facilities')->where('booking_mode', '!=', 'form')->update(['contact_only' => true]);

        Schema::table('facilities', function (Blueprint $table) {
            $table->dropColumn('booking_mode');
        });

        Schema::table('events', function (Blueprint $table) {
            $table->dropColumn('booking_mode');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Fields of the paper "Form Booking Area Wisata": the group, the address and the payment
     * preference belong to the order; the extra facilities and the arrival/departure times to the rental.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('customer_group')->nullable()->after('customer_name');
            $table->text('customer_address')->nullable()->after('customer_phone');
            $table->string('payment_preference', 20)->nullable()->after('notes');
            $table->timestamp('terms_accepted_at')->nullable()->after('payment_preference');
        });

        Schema::table('reservations', function (Blueprint $table): void {
            $table->string('other_facilities')->nullable()->after('activity');
            $table->string('arrival_time', 5)->nullable()->after('other_facilities');
            $table->string('departure_time', 5)->nullable()->after('arrival_time');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table): void {
            $table->dropColumn(['other_facilities', 'arrival_time', 'departure_time']);
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['customer_group', 'customer_address', 'payment_preference', 'terms_accepted_at']);
        });
    }
};

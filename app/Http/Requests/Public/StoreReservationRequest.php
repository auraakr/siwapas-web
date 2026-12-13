<?php

namespace App\Http\Requests\Public;

use App\Domain\Catalog\Enums\BookingUnit;
use App\Domain\Catalog\Models\Facility;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    /**
     * The fields depend on how the facility is rented: by the block (date, start time, blocks), as a
     * fixed window (date), per person or per day without an availability check (date and days), or per
     * day with an availability check (check-in and check-out).
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $facility = $this->route('facility');
        $facility = $facility instanceof Facility ? $facility : null;

        $schedule = match (true) {
            $facility?->booking_unit === BookingUnit::PerBlock => [
                'date' => ['required', 'date_format:Y-m-d'],
                'start_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
                'blocks' => ['required', 'integer', 'min:1', 'max:'.$facility->maxBlocks()],
            ],
            $facility?->booking_unit === BookingUnit::FixedWindow => [
                'date' => ['required', 'date_format:Y-m-d'],
            ],
            $facility !== null && $this->usesDays($facility) => [
                'date' => ['required', 'date_format:Y-m-d'],
                'days' => ['nullable', 'integer', 'min:1', 'max:30'],
            ],
            default => [
                'check_in' => ['required', 'date_format:Y-m-d'],
                'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            ],
        };

        return [
            ...$schedule,
            'guests' => ['required', 'integer', 'min:1', 'max:1000'],
            'activity' => [$facility?->requires_activity ? 'required' : 'nullable', 'string', 'max:120'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Packages without an availability check and per-person rentals take a date and a number of days.
     */
    public function usesDays(Facility $facility): bool
    {
        return $facility->booking_unit === BookingUnit::PerPerson
            || ($facility->booking_unit === BookingUnit::PerDay && ! $facility->checks_availability);
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'check_out.after' => 'Tanggal check-out harus setelah tanggal check-in.',
            'start_time.regex' => 'Jam mulai tidak valid (contoh 09:00 atau 09:30).',
            'activity.required' => 'Jenis kegiatan/event wajib diisi.',
            'customer_phone.regex' => 'Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx.',
        ];
    }
}

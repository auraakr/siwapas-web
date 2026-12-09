<?php

namespace App\Http\Requests\Public;

use App\Domain\Catalog\Enums\RentalUnit;
use App\Domain\Catalog\Models\Facility;
use Illuminate\Foundation\Http\FormRequest;

class StoreReservationRequest extends FormRequest
{
    /**
     * Facilities rented by the block ask for a date, a start time and a number of blocks; the others
     * for check-in and check-out dates.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $facility = $this->route('facility');

        $schedule = $facility instanceof Facility && $facility->unit === RentalUnit::Block
            ? [
                'date' => ['required', 'date_format:Y-m-d'],
                'start_time' => ['required', 'regex:/^([01]\d|2[0-3]):00$/'],
                'blocks' => ['required', 'integer', 'min:1', 'max:'.(int) config('siwapas.block_rental.max_blocks')],
            ]
            : [
                'check_in' => ['required', 'date_format:Y-m-d'],
                'check_out' => ['required', 'date_format:Y-m-d', 'after:check_in'],
            ];

        return [
            ...$schedule,
            'guests' => ['required', 'integer', 'min:1', 'max:1000'],
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^(\+62|62|0)8[0-9]{7,12}$/'],
            'customer_email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'check_out.after' => 'Tanggal check-out harus setelah tanggal check-in.',
            'start_time.regex' => 'Jam mulai harus tepat pada jam (misalnya 09:00).',
            'customer_phone.regex' => 'Nomor telepon tidak valid. Gunakan format 08xxxxxxxxxx.',
        ];
    }
}

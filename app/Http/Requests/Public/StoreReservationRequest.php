<?php

namespace App\Http\Requests\Public;

use App\Domain\Booking\Services\BlockSchedule;
use App\Domain\Booking\Services\BookingFormSettings;
use App\Domain\Catalog\Enums\BookingUnit;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Payment\Enums\PaymentPreference;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreReservationRequest extends FormRequest
{
    /**
     * The fields depend on how the facility is rented: by the block (date, start time, blocks), as a
     * fixed window (date), per person or per day without an availability check (date and days), or per
     * day with an availability check (check-in and check-out).
     *
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        $facility = $this->route('facility');
        $facility = $facility instanceof Facility ? $facility : null;

        $schedule = match (true) {
            $facility?->booking_unit === BookingUnit::PerBlock => [
                'date' => ['required', 'date_format:Y-m-d'],
                'start_time' => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/', $this->startTimeInWindow($facility)],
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
            ...$this->formFieldRules($facility),
        ];
    }

    /**
     * The optional fields of the paper booking form. The managers switch each one on or off, and make
     * it mandatory, under Pengaturan > Formulir & Struk; a switched-off field is not accepted at all.
     *
     * @return array<string, array<int, mixed>>
     */
    private function formFieldRules(?Facility $facility): array
    {
        $settings = app(BookingFormSettings::class);
        $presence = fn (string $field): string => $settings->required($field) ? 'required' : 'nullable';
        $rules = [];

        if ($settings->enabled('group')) {
            $rules['group'] = [$presence('group'), 'string', 'max:255'];
        }

        if ($settings->enabled('address')) {
            $rules['address'] = [$presence('address'), 'string', 'max:500'];
        }

        if ($settings->enabled('other_facilities')) {
            $rules['other_facilities'] = [$presence('other_facilities'), 'string', 'max:255'];
        }

        // Timed rentals already carry their own start and end.
        if ($settings->enabled('arrival_time') && $facility !== null && ! $facility->booking_unit->isTimed()) {
            $time = ['regex:/^([01]\d|2[0-3]):[0-5]\d$/'];
            $rules['arrival_time'] = [$presence('arrival_time'), ...$time];
            $rules['departure_time'] = [$presence('arrival_time'), ...$time];
        }

        if ($settings->enabled('payment_preference')) {
            $rules['payment_preference'] = [$presence('payment_preference'), Rule::enum(PaymentPreference::class)];
        }

        if ($settings->terms(app()->getLocale()) !== []) {
            $rules['terms_accepted'] = ['accepted'];
        }

        return $rules;
    }

    /**
     * The start must be on the step and leave room for the chosen blocks inside the facility's own
     * booking hours, so the message can name them.
     */
    private function startTimeInWindow(Facility $facility): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($facility): void {
            if (! is_string($value) || ! preg_match('/^([01]\d|2[0-3]):([0-5]\d)$/', $value, $match)) {
                return;
            }

            $schedule = app(BlockSchedule::class);
            $blocks = max(1, min($facility->maxBlocks(), $this->integer('blocks', 1)));
            $times = $schedule->startTimes($facility, $blocks);

            if (in_array($value, $times, true)) {
                return;
            }

            $first = $times[0] ?? sprintf('%02d:00', $facility->openHour());
            $last = $times[count($times) - 1] ?? $first;
            $close = sprintf('%02d:00', $facility->closeHour());
            $step = $schedule->stepMinutes();

            $fail(app()->getLocale() === 'en'
                ? "Choose a start time from {$first} to {$last}, in {$step} minute steps. The rental must end by {$close} (WIB)."
                : "Pilih jam mulai antara {$first} dan {$last} (kelipatan {$step} menit). Sewa harus selesai paling lambat pukul {$close} WIB.");
        };
    }

    /**
     * Packages without an availability check and per-person rentals take a date and a number of days.
     */
    public function usesDays(Facility $facility): bool
    {
        return $facility->booking_unit === BookingUnit::PerPerson
            || ($facility->booking_unit === BookingUnit::PerDay && ! $facility->checks_availability);
    }

    private function text(string $indonesian, string $english): string
    {
        return app()->getLocale() === 'en' ? $english : $indonesian;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'check_out.after' => 'Tanggal check-out harus setelah tanggal check-in.',
            'start_time.regex' => app()->getLocale() === 'en'
                ? 'The start time is not valid (for example 09:00 or 09:30).'
                : 'Jam mulai tidak valid (contoh 09:00 atau 09:30).',
            'activity.required' => 'Jenis kegiatan/event wajib diisi untuk fasilitas ini, agar pengelola menyiapkan tempatnya.',
            'customer_name.required' => $this->text('Nama penanggung jawab wajib diisi, agar pengelola tahu siapa yang dihubungi untuk booking ini.', 'The name of the person in charge is required, so the managers know who to contact.'),
            'customer_phone.required' => $this->text('Nomor WhatsApp wajib diisi, karena pengelola mengonfirmasi booking lewat WhatsApp.', 'A WhatsApp number is required, because the managers confirm bookings on WhatsApp.'),
            'guests.required' => $this->text('Jumlah tamu wajib diisi, minimal 1 orang.', 'The number of guests is required, at least 1.'),
            'payment_preference.required' => $this->text('Pilih cara pembayaran dulu: tunai atau transfer bank.', 'Choose how you will pay first: cash or bank transfer.'),
            'payment_preference.enum' => $this->text('Cara pembayaran tidak dikenali. Pilih tunai atau transfer bank.', 'Unknown payment method. Choose cash or bank transfer.'),
            'group.required' => $this->text('Nama group / komunitas wajib diisi untuk booking ini.', 'The group / community name is required for this booking.'),
            'address.required' => $this->text('Alamat wajib diisi, agar pengelola tahu asal rombongan.', 'The address is required, so the managers know where the group comes from.'),
            'other_facilities.required' => $this->text('Fasilitas lainnya wajib diisi.', 'Other facilities is required.'),
            'arrival_time.required' => $this->text('Jam masuk wajib diisi, agar petugas siap menyambut rombongan.', 'The arrival time is required, so the officer is ready to welcome the group.'),
            'departure_time.required' => $this->text('Jam keluar wajib diisi, agar jadwal sewa tidak bentrok.', 'The departure time is required, so rental times do not overlap.'),
            'date.required' => $this->text('Pilih tanggal sewa dulu. Ketersediaan dan harga dihitung dari tanggal ini.', 'Pick the rental date first. Availability and price are calculated from it.'),
            'check_in.required' => $this->text('Pilih tanggal check-in dulu. Ketersediaan dan harga dihitung dari tanggal ini.', 'Pick the check-in date first. Availability and price are calculated from it.'),
            'check_out.required' => $this->text('Pilih tanggal check-out dulu. Tanggalnya harus setelah check-in.', 'Pick the check-out date first. It must be after the check-in date.'),
            'start_time.required' => $this->text('Pilih jam mulai dulu. Jam yang sudah terisi tidak bisa dipilih.', 'Pick a start time first. Times that are already booked cannot be chosen.'),
            'customer_email.email' => $this->text('Format email tidak valid. Contoh yang benar: nama@email.com.', 'This email address is not valid. A correct example: name@email.com.'),
            'terms_accepted.accepted' => app()->getLocale() === 'en'
                ? 'Please agree to the notes and house rules.'
                : 'Anda harus menyetujui catatan & tata tertib.',
            'arrival_time.regex' => app()->getLocale() === 'en' ? 'The time is not valid (for example 09:00).' : 'Jam tidak valid (contoh 09:00).',
            'departure_time.regex' => app()->getLocale() === 'en' ? 'The time is not valid (for example 17:00).' : 'Jam tidak valid (contoh 17:00).',
            'customer_phone.regex' => 'Nomor WhatsApp tidak valid. Gunakan format 08xxxxxxxxxx.',
        ];
    }
}

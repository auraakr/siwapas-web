<?php

namespace App\Domain\Booking\Services;

use App\Domain\Content\Models\SiteSetting;
use Illuminate\Container\Attributes\Singleton;

/**
 * What the managers configure for the reservation form and its printed documents, stored as one
 * JSON row in site_settings. Anything left empty falls back to config/siwapas.php.
 */
#[Singleton]
class BookingFormSettings
{
    public const KEY = 'booking.form';

    /**
     * The optional form fields the managers can switch on, off or make mandatory.
     */
    public const FIELDS = ['group', 'address', 'other_facilities', 'arrival_time', 'payment_preference'];

    /**
     * @var array<string, mixed>|null
     */
    private ?array $stored = null;

    /**
     * @return array<string, array{enabled: bool, required: bool}>
     */
    public function fields(): array
    {
        $stored = (array) ($this->stored()['fields'] ?? []);
        $fields = [];

        foreach (self::FIELDS as $name) {
            $default = (array) config("siwapas.booking_form.fields.{$name}");
            $override = (array) ($stored[$name] ?? []);

            $enabled = (bool) ($override['enabled'] ?? $default['enabled'] ?? false);
            $required = $enabled && (bool) ($override['required'] ?? $default['required'] ?? false);

            $fields[$name] = ['enabled' => $enabled, 'required' => $required];
        }

        return $fields;
    }

    public function enabled(string $field): bool
    {
        return $this->fields()[$field]['enabled'] ?? false;
    }

    public function required(string $field): bool
    {
        return $this->fields()[$field]['required'] ?? false;
    }

    /**
     * The notes and house rules in one language, one rule per entry.
     *
     * @return list<string>
     */
    public function terms(string $locale = 'id'): array
    {
        $locale = $locale === 'en' ? 'en' : 'id';
        $stored = $this->stored()['terms'][$locale] ?? null;

        $lines = is_array($stored) ? $stored : (array) config("siwapas.booking_form.terms.{$locale}");

        return array_values(array_filter(
            array_map(fn (mixed $line): string => is_string($line) ? trim($line) : '', $lines),
            fn (string $line): bool => $line !== '',
        ));
    }

    /**
     * Titles and labels of the booking form and receipt PDFs, plus the optional officer name and
     * position that are printed in the signature block (blank by default, to be signed by hand).
     *
     * @return array<string, string|null>
     */
    public function documents(): array
    {
        $stored = (array) ($this->stored()['documents'] ?? []);
        $documents = [];

        foreach (array_keys((array) config('siwapas.booking_form.documents')) as $key) {
            $value = $stored[$key] ?? null;

            $documents[$key] = is_string($value) && trim($value) !== ''
                ? trim($value)
                : (string) config("siwapas.booking_form.documents.{$key}");
        }

        foreach (['officer_name', 'officer_position'] as $key) {
            $value = $stored[$key] ?? null;
            $documents[$key] = is_string($value) && trim($value) !== '' ? trim($value) : null;
        }

        return $documents;
    }

    /**
     * @param  array{fields?: array<string, array{enabled?: bool, required?: bool}>, terms?: array{id?: list<string>|null, en?: list<string>|null}, documents?: array<string, string|null>}  $values
     */
    public function save(array $values): void
    {
        SiteSetting::query()->updateOrCreate(['key' => self::KEY], ['value' => [
            'fields' => $values['fields'] ?? [],
            'terms' => [
                'id' => $this->cleanLines($values['terms']['id'] ?? null),
                'en' => $this->cleanLines($values['terms']['en'] ?? null),
            ],
            'documents' => $values['documents'] ?? [],
        ]]);

        $this->stored = null;
    }

    /**
     * @return array<string, mixed>
     */
    private function stored(): array
    {
        return $this->stored ??= (array) SiteSetting::query()->where('key', self::KEY)->value('value');
    }

    /**
     * @param  list<string>|null  $lines
     * @return list<string>|null Null when empty, so the config default applies.
     */
    private function cleanLines(?array $lines): ?array
    {
        $clean = array_values(array_filter(array_map(trim(...), (array) $lines), fn (string $line): bool => $line !== ''));

        return $clean === [] ? null : $clean;
    }
}

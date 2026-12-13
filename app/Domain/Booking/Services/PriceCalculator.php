<?php

namespace App\Domain\Booking\Services;

use App\Domain\Catalog\Enums\PricingRuleType;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Catalog\Models\PricingRule;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class PriceCalculator
{
    /**
     * Price each night of the stay. The matching rule with the highest priority wins;
     * without a matching rule the facility base price applies.
     *
     * @return array{total: int, breakdown: list<array{date: string, price: int, rule: string|null}>}
     */
    public function calculate(Facility $facility, CarbonInterface $checkIn, CarbonInterface $checkOut): array
    {
        /** @var Collection<int, PricingRule> $rules */
        $rules = $facility->pricingRules()->orderByDesc('priority')->orderBy('id')->get();

        $breakdown = [];
        $total = 0;

        $end = $checkOut->toImmutable()->startOfDay();

        for ($night = $checkIn->toImmutable()->startOfDay(); $night->lt($end); $night = $night->addDay()) {
            $rule = $rules->first(fn (PricingRule $candidate): bool => $this->matches($candidate, $night));
            $price = $rule->price ?? $facility->base_price;

            $breakdown[] = [
                'date' => $night->toDateString(),
                'price' => $price,
                'rule' => $rule?->getTranslation('name', 'id'),
            ];
            $total += $price;
        }

        return ['total' => $total, 'breakdown' => $breakdown];
    }

    /**
     * Price each block of a block rental. The matching rule of the day a block starts on applies to that
     * block; without a matching rule the facility base price (the price of one block) applies.
     *
     * @return array{total: int, breakdown: list<array{date: string, from: string, to: string, price: int, rule: string|null}>}
     */
    public function calculateBlocks(Facility $facility, CarbonInterface $startsLocal, int $blocks): array
    {
        /** @var Collection<int, PricingRule> $rules */
        $rules = $facility->pricingRules()->orderByDesc('priority')->orderBy('id')->get();
        $hours = $facility->blockHours();

        $breakdown = [];
        $total = 0;

        for ($index = 0; $index < $blocks; $index++) {
            $from = $startsLocal->toImmutable()->addHours($index * $hours);
            $rule = $rules->first(fn (PricingRule $candidate): bool => $this->matches($candidate, $from->startOfDay()));
            $price = $rule->price ?? $facility->base_price;

            $breakdown[] = [
                'date' => $from->toDateString(),
                'from' => $from->format('H:i'),
                'to' => $from->addHours($hours)->format('H:i'),
                'price' => $price,
                'rule' => $rule?->getTranslation('name', 'id'),
            ];
            $total += $price;
        }

        return ['total' => $total, 'breakdown' => $breakdown];
    }

    /**
     * The price of a fixed window (one package for the whole day, such as Full Day). The matching pricing
     * rule of that day applies; otherwise the facility base price.
     *
     * @return array{total: int, breakdown: list<array{date: string, price: int, rule: string|null}>}
     */
    public function calculateFixedWindow(Facility $facility, CarbonInterface $date): array
    {
        return $this->calculate($facility, $date, $date->toImmutable()->addDay());
    }

    /**
     * The price per person: the price of every night is multiplied by the number of people.
     *
     * @return array{total: int, breakdown: list<array{date: string, price: int, rule: string|null, people: int}>}
     */
    public function calculatePerPerson(Facility $facility, CarbonInterface $checkIn, CarbonInterface $checkOut, int $people): array
    {
        $nights = $this->calculate($facility, $checkIn, $checkOut);

        $breakdown = array_map(fn (array $night): array => [
            ...$night,
            'price' => $night['price'] * $people,
            'people' => $people,
        ], $nights['breakdown']);

        return ['total' => $nights['total'] * $people, 'breakdown' => $breakdown];
    }

    private function matches(PricingRule $rule, CarbonInterface $night): bool
    {
        if ($rule->date_from !== null && $night->lt($rule->date_from->startOfDay())) {
            return false;
        }

        if ($rule->date_to !== null && $night->gt($rule->date_to->startOfDay())) {
            return false;
        }

        $days = $rule->days_of_week ?? [];

        if ($days === []) {
            return match ($rule->type) {
                PricingRuleType::Weekday => $night->isWeekday(),
                PricingRuleType::Weekend => $night->isWeekend(),
                default => true,
            };
        }

        return in_array($night->dayOfWeekIso, $days, true);
    }
}

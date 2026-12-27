<?php

namespace App\Domain\Content\Actions;

use App\Domain\Content\Models\Testimonial;

class ListPublishedTestimonials
{
    /**
     * Published testimonials in the order the manager set, ready for the home page cards. A testimonial
     * without text in the visitor's language falls back to the other language.
     *
     * @return array<int, array{id: int, name: string, origin: ?string, quote: string, rating: ?int, image: ?string}>
     */
    public function handle(?int $limit = null): array
    {
        return Testimonial::query()
            ->with('media')
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->when($limit, fn ($query) => $query->limit($limit))
            ->get()
            ->map(fn (Testimonial $testimonial): array => [
                'id' => $testimonial->id,
                'name' => $testimonial->name,
                'origin' => $testimonial->origin ?: null,
                'quote' => $testimonial->quote,
                'rating' => $testimonial->rating,
                'image' => $testimonial->getFirstMediaUrl('default') ?: null,
            ])
            ->filter(fn (array $item): bool => trim($item['quote']) !== '')
            ->values()
            ->all();
    }
}

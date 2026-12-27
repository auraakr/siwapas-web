<?php

namespace App\Domain\Content\Actions;

use App\Domain\Catalog\Actions\ListEventVenues;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Catalog\Services\BookingChannel;
use App\Domain\Content\Enums\DestinationType;
use App\Domain\Content\Enums\PublishStatus;
use App\Domain\Content\Models\Article;
use App\Domain\Content\Models\Destination;
use App\Domain\Content\Models\Faq;
use App\Domain\Content\Models\Poster;
use App\Domain\Content\Models\SiteSetting;
use App\Domain\Content\Services\SiteSettings;
use App\Domain\Event\Enums\EventStatus;
use App\Domain\Event\Models\Event;
use Spatie\MediaLibrary\HasMedia;

/**
 * Everything the public landing page shows, as plain arrays for Inertia.
 */
class GetLandingPageContent
{
    /** How many destinations the home page shows before linking to the full list. */
    private const DESTINATION_LIMIT = 6;

    public function __construct(
        private ListPublishedProducts $listPublishedProducts,
        private ListEventVenues $listEventVenues,
        private ListPublishedTestimonials $listPublishedTestimonials,
        private SiteSettings $settings,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(): array
    {
        return [
            'images' => [
                'hero' => $this->image(SiteSetting::HERO_IMAGE),
                'about' => $this->image(SiteSetting::ABOUT_IMAGE),
            ],
            'video_url' => config('siwapas.landing.video_url') ?: null,
            'visit' => [
                'hours' => $this->settings->contact()['hours'],
                'admission' => $this->settings->admissionFor(app()->getLocale()),
            ],
            'destinations' => $this->destinations(DestinationType::Destination, self::DESTINATION_LIMIT),
            'destinations_has_more' => $this->publishedCount(DestinationType::Destination) > self::DESTINATION_LIMIT,
            'facilities' => $this->facilities(),
            'event_venues' => $this->listEventVenues->handle(),
            'products' => $this->listPublishedProducts->handle(limit: 4),
            'posters' => $this->posters(),
            'events' => $this->events(),
            'articles' => $this->articles(),
            'faqs' => $this->faqs(),
            'testimonials' => $this->listPublishedTestimonials->handle(),
        ];
    }

    /**
     * The photo uploaded under Pengaturan Situs, else one dropped into public/images/landing
     * (hero.jpg, about.jpg, ...), else null so the page shows its own placeholder.
     */
    private function image(string $name): ?string
    {
        $uploaded = $this->settings->imageUrl($name);

        if ($uploaded !== null) {
            return $uploaded;
        }

        foreach (['jpg', 'jpeg', 'webp', 'png'] as $extension) {
            if (is_file(public_path("images/landing/{$name}.{$extension}"))) {
                return asset("images/landing/{$name}.{$extension}");
            }
        }

        return null;
    }

    private function imageOf(HasMedia $model): ?string
    {
        return $model->getFirstMediaUrl('default') ?: null;
    }

    private function publishedCount(DestinationType $type): int
    {
        return Destination::query()->where('type', $type)->where('status', PublishStatus::Published)->count();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function destinations(DestinationType $type, int $limit): array
    {
        return Destination::query()
            ->with('media')
            ->where('type', $type)
            ->where('status', PublishStatus::Published)
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->limit($limit)
            ->get()
            ->map(fn (Destination $destination): array => [
                'id' => $destination->id,
                'slug' => $destination->slug,
                'name' => $destination->name,
                'summary' => $destination->summary,
                'address' => $destination->address,
                'image' => $this->imageOf($destination),
                'is_featured' => $destination->is_featured,
                'requires_reservation' => $destination->requires_reservation,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function facilities(): array
    {
        return Facility::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->limit(6)
            ->get()
            ->map(fn (Facility $facility): array => [
                'slug' => $facility->slug,
                'name' => $facility->name,
                'capacity' => $facility->capacity,
                'base_price' => $facility->base_price,
                'price_label' => $facility->price_label ?: null,
                'booking_mode' => app(BookingChannel::class)->effective($facility)->value,
                'unit' => $facility->unit->value,
                'booking_unit' => $facility->booking_unit->value,
                'block_hours' => $facility->blockHours(),
            ])
            ->values()
            ->all();
    }

    /**
     * Posters without an uploaded image are skipped, since the carousel has nothing to show for them.
     *
     * @return array<int, array<string, mixed>>
     */
    private function posters(): array
    {
        return Poster::query()
            ->with('media')
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->orderByDesc('id')
            ->get()
            ->map(fn (Poster $poster): array => [
                'id' => $poster->id,
                'title' => $poster->title,
                'alt' => $poster->alt ?: $poster->title,
                'image' => $this->imageOf($poster),
            ])
            ->filter(fn (array $poster): bool => $poster['image'] !== null)
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function events(): array
    {
        return Event::query()
            ->with('media')
            ->where('status', EventStatus::Published)
            ->where('starts_at', '>=', now())
            ->orderBy('starts_at')
            ->limit(3)
            ->get()
            ->map(fn (Event $event): array => [
                'slug' => $event->slug,
                'title' => $event->title,
                'starts_at' => $event->starts_at->toIso8601String(),
                'location_name' => $event->location_name,
                'fee' => $event->fee,
                'image' => $event->getFirstMediaUrl('default') ?: null,
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function articles(): array
    {
        return Article::query()
            ->with('media')
            ->where('status', PublishStatus::Published)
            ->where('published_at', '<=', now())
            ->latest('published_at')
            ->limit(3)
            ->get()
            ->map(fn (Article $article): array => [
                'id' => $article->id,
                'title' => $article->title,
                'excerpt' => $article->excerpt,
                'category' => $article->category->value,
                'author' => $article->author_name,
                'published_at' => $article->published_at?->toIso8601String(),
                'image' => $this->imageOf($article),
            ])
            ->values()
            ->all();
    }

    /**
     * @return array<int, array<string, string>>
     */
    private function faqs(): array
    {
        return Faq::query()
            ->where('is_published', true)
            ->orderBy('sort_order')
            ->limit(6)
            ->get()
            ->map(fn (Faq $faq): array => [
                'question' => $faq->question,
                'answer' => $faq->answer,
            ])
            ->values()
            ->all();
    }
}

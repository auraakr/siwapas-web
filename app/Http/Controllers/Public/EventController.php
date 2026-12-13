<?php

namespace App\Http\Controllers\Public;

use App\Domain\Catalog\Actions\ListEventVenues;
use App\Domain\Catalog\Services\BookingChannel;
use App\Domain\Event\Actions\BuildEventCalendar;
use App\Domain\Event\Enums\EventStatus;
use App\Domain\Event\Models\Event;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    /**
     * Upcoming events plus a month calendar. The calendar follows ?bulan=YYYY-MM (current month in
     * Asia/Jakarta otherwise); switching months reloads only the calendar prop.
     */
    public function index(Request $request, ListEventVenues $listEventVenues, BuildEventCalendar $buildEventCalendar): Response
    {
        return Inertia::render('public/events/index', [
            'calendar' => fn (): array => $buildEventCalendar->handle($request->string('bulan')->toString() ?: null),
            'event_venues' => fn (): array => $listEventVenues->handle(),
            'events' => fn () => Event::query()
                ->with('media')
                ->where('status', EventStatus::Published)
                ->where('starts_at', '>=', now()->startOfDay())
                ->orderBy('starts_at')
                ->get()
                ->map(fn (Event $event): array => [
                    'slug' => $event->slug,
                    'title' => $event->title,
                    'summary' => $event->description ? Str::limit(Str::squish($event->description), 140) : null,
                    'starts_at' => $event->starts_at->toIso8601String(),
                    'location_name' => $event->location_name,
                    'fee' => $event->fee,
                    'image' => $event->getFirstMediaUrl('default') ?: null,
                ]),
        ]);
    }

    public function show(Event $event, BookingChannel $channel): Response
    {
        abort_unless($event->status === EventStatus::Published, 404);

        $taken = (int) $event->registrations()->where('is_active', true)->sum('participant_count');

        return Inertia::render('public/events/show', [
            'event' => [
                'slug' => $event->slug,
                'title' => $event->title,
                'description' => $event->description,
                'organizer' => $event->organizer,
                'location_name' => $event->location_name,
                'address' => $event->address,
                'starts_at' => $event->starts_at->toIso8601String(),
                'ends_at' => $event->ends_at?->toIso8601String(),
                'fee' => $event->fee,
                'images' => $event->getMedia('default')
                    ->map(fn ($media): string => $media->getUrl())
                    ->values()
                    ->all(),
                'requirements' => $event->requirements,
                'booking_mode' => $channel->effective($event)->value,
                'remaining_quota' => $event->quota === null ? null : max(0, $event->quota - $taken),
            ],
            'registration_code' => session('registration_code'),
        ]);
    }
}

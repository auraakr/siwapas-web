<?php

namespace App\Filament\Resources\ReservationResource\Pages;

use App\Domain\Booking\Models\Reservation;
use App\Domain\Payment\Enums\OrderStatus;
use App\Filament\Resources\ReservationResource;
use App\Filament\Widgets\ReservationAgendaStats;
use Carbon\CarbonImmutable;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

/**
 * The reservations as an agenda: by default the confirmed bookings from today on, grouped by
 * check-in date, so the managers see who arrives next and what to prepare.
 */
class ListReservations extends ListRecords
{
    protected static string $resource = ReservationResource::class;

    public function getDefaultActiveTab(): string|int|null
    {
        return 'upcoming';
    }

    /**
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'upcoming' => Tab::make('Akan datang')
                ->icon('heroicon-o-calendar-days')
                ->badge(fn (): int => $this->upcoming(Reservation::query())->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $this->upcoming($query)),
            'in_progress' => Tab::make('Sedang berlangsung')
                ->icon('heroicon-o-home-modern')
                ->badge(fn (): int => $this->inProgress(Reservation::query())->count())
                ->badgeColor('info')
                ->modifyQueryUsing(fn (Builder $query): Builder => $this->inProgress($query)),
            'unpaid' => Tab::make('Belum dibayar')
                ->icon('heroicon-o-clock')
                ->badge(fn (): int => $this->unpaid(Reservation::query())->count())
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query): Builder => $this->unpaid($query)),
            'all' => Tab::make('Semua')
                ->icon('heroicon-o-queue-list'),
        ];
    }

    /**
     * Confirmed bookings that start today or later.
     *
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    private function upcoming(Builder $query): Builder
    {
        return $query->booked()->startingFrom($this->today());
    }

    /**
     * Confirmed bookings whose guests are on site today.
     *
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    private function inProgress(Builder $query): Builder
    {
        return $query->booked()->inProgressOn($this->today());
    }

    /**
     * Bookings that still wait for their first payment to be paid or verified.
     *
     * @param  Builder<Reservation>  $query
     * @return Builder<Reservation>
     */
    private function unpaid(Builder $query): Builder
    {
        return $query
            ->where('is_active', true)
            ->whereHas('order', fn (Builder $order) => $order->whereIn('status', [OrderStatus::PendingPayment, OrderStatus::AwaitingVerification]))
            ->startingFrom($this->today());
    }

    private function today(): string
    {
        return CarbonImmutable::now((string) config('siwapas.display_timezone'))->toDateString();
    }

    protected function getHeaderWidgets(): array
    {
        return [ReservationAgendaStats::class];
    }

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}

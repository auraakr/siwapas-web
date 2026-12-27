<?php

namespace App\Filament\Widgets;

use App\Domain\Booking\Models\Reservation;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Models\Order;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Database\Eloquent\Builder;

/**
 * What the managers have to prepare soon: arrivals today and this week, guests on site, and the
 * settlement money still to collect. Shown on the reservations list only, not on the dashboard.
 */
class ReservationAgendaStats extends StatsOverviewWidget
{
    protected static bool $isDiscovered = false;

    protected static bool $isLazy = false;

    protected static ?string $pollingInterval = null;

    protected function getStats(): array
    {
        $today = CarbonImmutable::now((string) config('siwapas.display_timezone'))->startOfDay();
        $todayDate = $today->toDateString();
        $weekEnd = $today->addDays(7)->toDateString();

        $arrivingToday = Reservation::query()->booked()->whereDate('check_in', $todayDate)->count();
        $arrivingThisWeek = Reservation::query()->booked()
            ->whereDate('check_in', '>', $todayDate)
            ->whereDate('check_in', '<=', $weekEnd)
            ->count();
        $onSite = Reservation::query()->booked()->inProgressOn($todayDate)->count();

        $toCollect = (int) Order::query()
            ->whereIn('status', [OrderStatus::DpPaid, OrderStatus::AwaitingSettlementVerification])
            ->whereHas('reservation', fn (Builder $reservation) => $reservation->booked()->where(
                fn (Builder $range) => $range->startingFrom($todayDate)->orWhere(fn (Builder $now) => $now->inProgressOn($todayDate)),
            ))
            ->sum('remaining_amount');

        return [
            Stat::make('Check-in hari ini', $arrivingToday)
                ->description('Siapkan fasilitas sebelum tamu datang')
                ->color($arrivingToday > 0 ? 'warning' : 'gray'),
            Stat::make('7 hari ke depan', $arrivingThisWeek)
                ->description('Booking terkonfirmasi yang akan datang')
                ->color('success'),
            Stat::make('Sedang berlangsung', $onSite)
                ->description('Tamu yang masih di lokasi')
                ->color('info'),
            Stat::make('Pelunasan yang akan ditagih', 'Rp '.number_format($toCollect, 0, ',', '.'))
                ->description('Sisa pembayaran booking mendatang dan berlangsung')
                ->color($toCollect > 0 ? 'warning' : 'gray'),
        ];
    }
}

<?php

namespace App\Filament\Resources\ReservationResource\Pages;

use App\Domain\Booking\Models\Reservation;
use App\Domain\Booking\Services\BookingDocuments;
use App\Filament\Resources\ReservationResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewReservation extends ViewRecord
{
    protected static string $resource = ReservationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('printForm')
                ->label('Cetak form booking')
                ->icon('heroicon-o-printer')
                ->action(fn (Reservation $record) => response()->streamDownload(
                    fn () => print (app(BookingDocuments::class)->bookingForm($record->order)->output()),
                    "form-booking-{$record->order->code}.pdf",
                    ['Content-Type' => 'application/pdf'],
                )),
            Actions\EditAction::make(),
        ];
    }
}

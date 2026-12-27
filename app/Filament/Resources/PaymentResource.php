<?php

namespace App\Filament\Resources;

use App\Domain\Booking\Services\BookingDocuments;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Enums\PaymentType;
use App\Domain\Payment\Models\Payment;
use App\Filament\Resources\PaymentResource\Pages;
use App\Filament\Support\PaymentPresenter;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Payments are never created, edited or deleted by hand: they only move through
 * the verify and reject actions so the financial history stays intact.
 */
class PaymentResource extends Resource
{
    protected static ?string $model = Payment::class;

    protected static ?string $navigationIcon = 'heroicon-o-check-badge';

    protected static ?string $navigationGroup = 'Pesanan & Pembayaran';

    protected static ?string $navigationLabel = 'Verifikasi Pembayaran';

    protected static ?string $modelLabel = 'pembayaran';

    protected static ?string $pluralModelLabel = 'pembayaran';

    protected static ?int $navigationSort = 2;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = Payment::query()
            ->where('status', PaymentStatus::Pending)
            ->whereHas('order', fn (Builder $order) => $order->whereIn('status', OrderStatus::awaitingDecision()))
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['order', 'proofs']))
            ->columns([
                Tables\Columns\TextColumn::make('order.code')->label('Pesanan')->searchable(isIndividual: true)->sortable(),
                Tables\Columns\TextColumn::make('order.customer_name')->sortable()->label('Pemesan')->searchable(isIndividual: true),
                Tables\Columns\TextColumn::make('type')->sortable()
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (PaymentType $state): string => PaymentPresenter::typeLabel($state))
                    ->color(fn (PaymentType $state): string => PaymentPresenter::typeColor($state)),
                Tables\Columns\TextColumn::make('expected_amount')->sortable()->label('Nominal')->money('IDR', locale: 'id'),
                Tables\Columns\TextColumn::make('method')->sortable()
                    ->label('Metode')
                    ->formatStateUsing(fn (string $state): string => PaymentPresenter::methodLabel($state)),
                Tables\Columns\TextColumn::make('proofs_count')->sortable()->label('Bukti')->counts('proofs'),
                Tables\Columns\TextColumn::make('status')->sortable()
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Pending => 'Menunggu',
                        PaymentStatus::Verified => 'Terverifikasi',
                        PaymentStatus::Rejected => 'Ditolak',
                    })
                    ->color(fn (PaymentStatus $state): string => match ($state) {
                        PaymentStatus::Pending => 'warning',
                        PaymentStatus::Verified => 'success',
                        PaymentStatus::Rejected => 'danger',
                    }),
                Tables\Columns\TextColumn::make('rejection_reason')->searchable(isIndividual: true)->sortable()->label('Alasan ditolak')->placeholder('-')->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('created_at')->label('Dibuat')->dateTime('d M Y H:i', config('siwapas.display_timezone'))->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(['pending' => 'Menunggu', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak']),
                Tables\Filters\SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(PaymentPresenter::typeOptions()),
            ])
            ->recordUrl(fn (Payment $record): string => static::getUrl('view', ['record' => $record]))
            ->actions([
                Tables\Actions\ViewAction::make()->label('Lihat detail'),
                Tables\Actions\Action::make('receipt')
                    ->label('Cetak struk')
                    ->icon('heroicon-o-printer')
                    ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::Verified)
                    ->action(fn (Payment $record) => response()->streamDownload(
                        fn () => print (app(BookingDocuments::class)->receipt($record)->output()),
                        "tanda-terima-{$record->order->code}-{$record->id}.pdf",
                        ['Content-Type' => 'application/pdf'],
                    )),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ManagePayments::route('/'),
            'view' => Pages\ViewPayment::route('/{record}'),
        ];
    }
}

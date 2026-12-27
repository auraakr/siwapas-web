<?php

namespace App\Filament\Resources\PaymentResource\Pages;

use App\Domain\Booking\Services\BookingDocuments;
use App\Domain\Payment\Actions\RecordCashPayment;
use App\Domain\Payment\Actions\RejectPayment;
use App\Domain\Payment\Actions\ReopenPayment;
use App\Domain\Payment\Actions\UpdateRejectionReason;
use App\Domain\Payment\Actions\VerifyPayment;
use App\Domain\Payment\Enums\OrderStatus;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Enums\PaymentType;
use App\Domain\Payment\Exceptions\InvalidOrderTransition;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Filament\Resources\PaymentResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;

/**
 * Every payment of one order on a single page, split into the down payment (or full payment) and the
 * settlement. The managers verify, reject (with a reason), record cash, and can withdraw a
 * verification again; each decision is written to the payment's history, which the renter sees too.
 */
class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    protected static string $view = 'filament.pages.view-payment';

    public function getTitle(): string|Htmlable
    {
        return 'Pembayaran '.$this->order()->code;
    }

    public function order(): Order
    {
        $payment = Payment::query()->whereKey($this->getRecord()->getKey())->firstOrFail();

        return Order::query()
            ->with(['reservation.facility', 'eventRegistration.event'])
            ->findOrFail($payment->order_id);
    }

    /**
     * The payments of the order, oldest first, with proofs and history.
     *
     * @return Collection<int, Payment>
     */
    public function payments(): Collection
    {
        return Payment::query()
            ->with(['proofs', 'events.actor', 'verifier'])
            ->where('order_id', $this->order()->id)
            ->orderBy('id')
            ->get();
    }

    public function canDecide(Payment $payment, Order $order): bool
    {
        $expected = $payment->type === PaymentType::Settlement
            ? OrderStatus::AwaitingSettlementVerification
            : OrderStatus::AwaitingVerification;

        return $payment->status === PaymentStatus::Pending && $order->status === $expected;
    }

    public function canRecordCash(Payment $payment, Order $order): bool
    {
        return $payment->status === PaymentStatus::Pending
            && $payment->type !== PaymentType::Settlement
            && $order->status === OrderStatus::PendingPayment
            && ($order->expires_at === null || $order->expires_at->isFuture());
    }

    /**
     * A verification can be withdrawn while the booking is not further along than that payment: a
     * down payment only while the settlement is not verified, a settlement while it is.
     */
    public function canReopen(Payment $payment, Order $order): bool
    {
        $from = match ($payment->type) {
            PaymentType::Settlement => OrderStatus::PaidInFull,
            PaymentType::DownPayment => OrderStatus::DpPaid,
            PaymentType::Full => OrderStatus::Confirmed,
        };

        return $payment->status === PaymentStatus::Verified && $order->status === $from;
    }

    public function canEditReason(Payment $payment): bool
    {
        return $payment->status === PaymentStatus::Rejected;
    }

    public function verifyAction(): Action
    {
        return Action::make('verify')
            ->label('Verifikasi')
            ->icon('heroicon-o-check-circle')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Verifikasi pembayaran')
            ->modalDescription(fn (array $arguments): string => match ($this->target($arguments)->type) {
                PaymentType::DownPayment => 'DP diterima: booking terkonfirmasi dan slot tetap terkunci. Sisa pelunasan dibayar kemudian.',
                PaymentType::Settlement => 'Pelunasan diterima: reservasi ditandai lunas.',
                PaymentType::Full => 'Pesanan akan dikonfirmasi dan slot tetap terkunci.',
            })
            ->action(fn (array $arguments) => $this->decide(
                fn (Payment $payment) => app(VerifyPayment::class)->handle($payment, $this->admin()),
                $arguments,
                'Pembayaran diverifikasi.',
            ));
    }

    public function cashAction(): Action
    {
        return Action::make('cash')
            ->label('Catat tunai')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Catat pembayaran tunai')
            ->modalDescription('Uang tunai sudah diterima petugas di lokasi. Pembayaran ditandai terverifikasi dan booking terkonfirmasi.')
            ->action(fn (array $arguments) => $this->decide(
                fn (Payment $payment) => app(RecordCashPayment::class)->handle($payment, $this->admin()),
                $arguments,
                'Pembayaran tunai dicatat.',
            ));
    }

    public function rejectAction(): Action
    {
        return Action::make('reject')
            ->label('Tolak')
            ->icon('heroicon-o-x-circle')
            ->color('danger')
            ->modalHeading('Tolak pembayaran')
            ->modalDescription(fn (array $arguments): string => $this->target($arguments)->type === PaymentType::Settlement
                ? 'Booking tetap berlaku. Penyewa dapat mengunggah bukti pelunasan lagi.'
                : 'Penyewa dapat mengunggah bukti baru selama batas waktu pembayaran belum lewat. Jika sudah lewat, pesanan kedaluwarsa dan slot dilepas.')
            ->form(fn (array $arguments): array => [
                Forms\Components\TextInput::make('reason')
                    ->label('Alasan penolakan (ditampilkan ke penyewa)')
                    ->required()
                    ->maxLength(500),
                Forms\Components\Toggle::make('permanent')
                    ->label('Tolak permanen (misalnya bukti palsu): pesanan ditolak dan slot dilepas')
                    ->default(false)
                    ->visible($this->target($arguments)->type !== PaymentType::Settlement),
            ])
            ->action(function (array $data, array $arguments): void {
                $payment = $this->target($arguments);

                try {
                    app(RejectPayment::class)->handle($payment, $this->admin(), $data['reason'], (bool) ($data['permanent'] ?? false));
                } catch (InvalidOrderTransition) {
                    $this->alreadyProcessed();

                    return;
                }

                Notification::make()->title(match ($payment->order->refresh()->status) {
                    OrderStatus::PendingPayment => 'Pembayaran ditolak. Penyewa dapat mengunggah ulang.',
                    OrderStatus::DpPaid => 'Pelunasan ditolak. Booking tetap berlaku.',
                    OrderStatus::Expired => 'Pembayaran ditolak. Batas waktu sudah lewat, pesanan kedaluwarsa dan slot dilepas.',
                    default => 'Pembayaran ditolak permanen dan slot dilepas.',
                })->success()->send();
            });
    }

    public function reopenAction(): Action
    {
        return Action::make('reopen')
            ->label('Batalkan verifikasi')
            ->icon('heroicon-o-arrow-uturn-left')
            ->color('warning')
            ->modalIcon('heroicon-o-exclamation-triangle')
            ->modalHeading('Batalkan verifikasi pembayaran?')
            ->modalDescription(fn (array $arguments): string => match ($this->target($arguments)->type) {
                PaymentType::Settlement => 'Peringatan: reservasi tidak lagi berstatus lunas dan kembali menunggu verifikasi pelunasan. Booking tetap berlaku karena DP sudah terverifikasi. Penyewa akan melihat alasan Anda di halaman pesanannya.',
                PaymentType::DownPayment => 'Peringatan: booking tidak lagi terkonfirmasi dan kembali menunggu verifikasi. Slot tetap dikunci. Setelah ini pembayaran harus diverifikasi atau ditolak lagi. Penyewa akan melihat alasan Anda di halaman pesanannya.',
                PaymentType::Full => 'Peringatan: pesanan tidak lagi terkonfirmasi dan kembali menunggu verifikasi. Slot tetap dikunci. Penyewa akan melihat alasan Anda di halaman pesanannya.',
            })
            ->modalSubmitActionLabel('Ya, batalkan verifikasi')
            ->form([
                Forms\Components\Textarea::make('reason')
                    ->label('Alasan (ditampilkan ke penyewa)')
                    ->required()
                    ->maxLength(500)
                    ->rows(3),
            ])
            ->action(fn (array $data, array $arguments) => $this->decide(
                fn (Payment $payment) => app(ReopenPayment::class)->handle($payment, $this->admin(), $data['reason']),
                $arguments,
                'Verifikasi dibatalkan. Pembayaran kembali menunggu keputusan.',
            ));
    }

    public function reasonAction(): Action
    {
        return Action::make('reason')
            ->label('Ubah alasan')
            ->icon('heroicon-o-pencil-square')
            ->color('gray')
            ->modalHeading('Ubah alasan penolakan')
            ->modalDescription('Keputusan tidak berubah; hanya alasan yang dilihat penyewa yang diperbarui.')
            ->fillForm(fn (array $arguments): array => ['reason' => $this->target($arguments)->rejection_reason])
            ->form([
                Forms\Components\TextInput::make('reason')
                    ->label('Alasan penolakan (ditampilkan ke penyewa)')
                    ->required()
                    ->maxLength(500),
            ])
            ->action(fn (array $data, array $arguments) => $this->decide(
                fn (Payment $payment) => app(UpdateRejectionReason::class)->handle($payment, $this->admin(), $data['reason']),
                $arguments,
                'Alasan penolakan diperbarui.',
            ));
    }

    public function receiptAction(): Action
    {
        return Action::make('receipt')
            ->label('Cetak struk')
            ->icon('heroicon-o-printer')
            ->color('gray')
            ->action(function (array $arguments) {
                $payment = $this->target($arguments);

                return response()->streamDownload(
                    fn () => print (app(BookingDocuments::class)->receipt($payment)->output()),
                    "tanda-terima-{$payment->order->code}-{$payment->id}.pdf",
                    ['Content-Type' => 'application/pdf'],
                );
            });
    }

    /**
     * The payment an action was mounted for, which must belong to the order shown on this page.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function target(array $arguments): Payment
    {
        $payment = Payment::query()->with('order')->findOrFail((int) ($arguments['payment'] ?? 0));

        abort_unless($payment->order_id === $this->order()->id, 404);

        return $payment;
    }

    /**
     * @param  callable(Payment): mixed  $decision
     * @param  array<string, mixed>  $arguments
     */
    private function decide(callable $decision, array $arguments, string $success): void
    {
        try {
            $decision($this->target($arguments));
        } catch (InvalidOrderTransition) {
            $this->alreadyProcessed();

            return;
        }

        Notification::make()->title($success)->success()->send();
    }

    private function alreadyProcessed(): void
    {
        Notification::make()->title('Pembayaran ini sudah diproses atau statusnya berubah. Muat ulang halaman.')->danger()->send();
    }

    private function admin(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}

<?php

namespace App\Domain\Booking\Services;

use App\Domain\Catalog\Models\Facility;
use App\Domain\Content\Services\SiteSettings;
use App\Domain\Payment\Enums\PaymentPreference;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Enums\PaymentType;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Domain\Payment\Services\RupiahInWords;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDocument;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Builds the two printed documents of a rental: the "Form Booking Area Wisata" (what the renter
 * asked for) and the "Tanda Terima Pembayaran" (a receipt for one verified payment). Titles, house
 * rules and the signature block come from BookingFormSettings, so the managers edit them in the
 * admin panel; the signature blocks only carry blank name and position lines for a hand signature.
 */
class BookingDocuments
{
    public function __construct(
        private BookingFormSettings $settings,
        private SiteSettings $siteSettings,
        private RupiahInWords $inWords,
    ) {}

    public function bookingForm(Order $order): PdfDocument
    {
        $order->loadMissing('reservation.facility');
        $reservation = $order->reservation ?? throw new InvalidArgumentException('Only reservations have a booking form.');

        $timezone = (string) config('siwapas.display_timezone');
        $timed = ! $reservation->is_all_day;

        $first = $reservation->check_in->toImmutable();
        $last = $reservation->check_out->toImmutable()->subDay();

        $facilities = Facility::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Facility $facility): array => [
                'name' => $facility->name,
                'price' => $this->priceText($facility),
                'checked' => $facility->id === $reservation->facility_id,
            ]);

        return $this->render('pdf.booking-form', [
            'docs' => $this->settings->documents(),
            'order' => $order,
            'reservation' => $reservation,
            'facilities' => $facilities,
            'preference' => $order->payment_preference !== null ? PaymentPreference::tryFrom($order->payment_preference) : null,
            'eventDate' => $last->greaterThan($first)
                ? $this->date($first).' – '.$this->date($last)
                : $this->date($first),
            'enterTime' => $timed
                ? $reservation->starts_at?->setTimezone($timezone)->format('H:i')
                : $reservation->arrival_time,
            'exitTime' => $timed
                ? $reservation->ends_at?->setTimezone($timezone)->format('H:i')
                : $reservation->departure_time,
            'terms' => $this->settings->terms('id'),
            'logo' => public_path('images/brand/logo-pdf.png'),
            'printedAt' => CarbonImmutable::now($timezone)->settings(['locale' => 'id'])->translatedFormat('d F Y H:i'),
        ]);
    }

    public function receipt(Payment $payment): PdfDocument
    {
        if ($payment->status !== PaymentStatus::Verified) {
            throw new InvalidArgumentException('A receipt is only issued for a verified payment.');
        }

        $payment->loadMissing('order.reservation.facility');
        $order = $payment->order;
        $timezone = (string) config('siwapas.display_timezone');
        $amount = $payment->expected_amount;

        return $this->render('pdf.payment-receipt', [
            'docs' => $this->settings->documents(),
            'payment' => $payment,
            'order' => $order,
            'number' => 'KW-'.$order->code.'-'.$payment->id,
            'date' => $this->date($payment->verified_at ?? $payment->updated_at),
            'amount' => 'Rp '.number_format($amount, 0, ',', '.'),
            'inWords' => ucfirst($this->inWords->convert($amount)),
            'facility' => $order->reservation?->facility->name,
            'kind' => match ($payment->type) {
                PaymentType::DownPayment => 'Uang muka (DP '.($order->dp_percentage ?? 0).'%)',
                PaymentType::Settlement => 'Pelunasan',
                PaymentType::Full => 'Pembayaran lunas',
            },
            'total' => 'Rp '.number_format($order->total - $order->unique_code, 0, ',', '.'),
            'showBalance' => $order->requiresDownPayment() && $payment->type === PaymentType::DownPayment,
            'remaining' => 'Rp '.number_format((int) $order->remaining_amount, 0, ',', '.'),
            'method' => $payment->method === Payment::METHOD_CASH ? 'Tunai' : 'Transfer bank',
            'contact' => $this->localPhone($this->siteSettings->contact()['whatsapp']),
            'logo' => public_path('images/brand/logo-pdf.png'),
            'printedAt' => CarbonImmutable::now($timezone)->settings(['locale' => 'id'])->translatedFormat('d F Y H:i'),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function render(string $view, array $data): PdfDocument
    {
        return Pdf::loadView($view, $data)->setPaper('a4');
    }

    /**
     * "6282117319996" or "+62 821..." as the local "082117319996" printed on paper.
     */
    private function localPhone(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        $digits = (string) preg_replace('/\D+/', '', $phone);

        return str_starts_with($digits, '62') ? '0'.substr($digits, 2) : $digits;
    }

    private function date(CarbonInterface $date): string
    {
        return $date->copy()
            ->setTimezone((string) config('siwapas.display_timezone'))
            ->locale('id')
            ->translatedFormat('d F Y');
    }

    private function priceText(Facility $facility): string
    {
        if (filled($facility->price_label)) {
            return (string) $facility->price_label;
        }

        if ($facility->base_price <= 0) {
            return '';
        }

        $price = $facility->base_price;

        return match (true) {
            $price >= 1_000_000 => rtrim(rtrim(number_format($price / 1_000_000, 1, ',', '.'), '0'), ',').' Jt',
            $price >= 1000 && $price % 1000 === 0 => intdiv($price, 1000).' Rb',
            default => number_format($price, 0, ',', '.'),
        };
    }
}

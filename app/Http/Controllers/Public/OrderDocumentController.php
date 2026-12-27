<?php

namespace App\Http\Controllers\Public;

use App\Domain\Booking\Services\BookingDocuments;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Models\Order;
use App\Domain\Payment\Models\Payment;
use App\Http\Controllers\Controller;
use Illuminate\Http\Response;

/**
 * The renter's own PDFs, reached through the private order link: the booking form and the receipt
 * of every payment the managers have verified.
 */
class OrderDocumentController extends Controller
{
    public function form(Order $order, BookingDocuments $documents): Response
    {
        abort_unless($order->reservation()->exists(), 404);

        return $documents->bookingForm($order)->download("form-booking-{$order->code}.pdf");
    }

    public function receipt(Order $order, Payment $payment, BookingDocuments $documents): Response
    {
        abort_unless($payment->order_id === $order->id && $payment->status === PaymentStatus::Verified, 404);

        return $documents->receipt($payment)->download("tanda-terima-{$order->code}-{$payment->id}.pdf");
    }
}

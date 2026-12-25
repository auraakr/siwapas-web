<?php

namespace App\Http\Controllers\Public;

use App\Domain\Booking\Actions\CreateBlockReservation;
use App\Domain\Booking\Actions\CreateReservation;
use App\Domain\Booking\DTOs\BlockReservationData;
use App\Domain\Booking\DTOs\ReservationData;
use App\Domain\Booking\Exceptions\BookingTooSoon;
use App\Domain\Booking\Exceptions\FacilityUnavailable;
use App\Domain\Catalog\Models\Facility;
use App\Domain\Catalog\Services\BookingChannel;
use App\Domain\Content\Services\SiteSettings;
use App\Domain\Payment\DTOs\CustomerData;
use App\Domain\Payment\Exceptions\PaymentNotPossible;
use App\Http\Controllers\Controller;
use App\Http\Requests\Public\StoreReservationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Date;

class ReservationController extends Controller
{
    public function store(StoreReservationRequest $request, Facility $facility, CreateReservation $createReservation, CreateBlockReservation $createBlockReservation): RedirectResponse
    {
        abort_unless($facility->is_active && app(BookingChannel::class)->acceptsForm($facility), 404);

        $english = app()->getLocale() === 'en';

        $timed = $facility->booking_unit->isTimed();
        $field = ($timed || $request->usesDays($facility)) ? 'date' : 'check_in';
        $activity = $request->filled('activity') ? $request->string('activity')->toString() : null;

        $customer = new CustomerData(
            name: $request->string('customer_name')->toString(),
            phone: $request->string('customer_phone')->toString(),
            email: $request->filled('customer_email') ? $request->string('customer_email')->toString() : null,
            notes: $request->filled('notes') ? $request->string('notes')->toString() : null,
            group: $request->validated('group'),
            address: $request->validated('address'),
            paymentPreference: $request->validated('payment_preference'),
            acceptedTerms: $request->boolean('terms_accepted'),
        );
        $otherFacilities = $request->validated('other_facilities');
        $arrivalTime = $request->validated('arrival_time');
        $departureTime = $request->validated('departure_time');

        try {
            if ($timed) {
                $order = $createBlockReservation->handle(new BlockReservationData(
                    facilityId: $facility->id,
                    date: $request->string('date')->toString(),
                    startTime: $request->string('start_time')->toString(),
                    blocks: max(1, $request->integer('blocks', 1)),
                    guests: $request->integer('guests'),
                    customer: $customer,
                    activity: $activity,
                    otherFacilities: $otherFacilities,
                ));
            } else {
                if ($request->usesDays($facility)) {
                    $checkIn = Date::parse($request->string('date')->toString());
                    $checkOut = $checkIn->copy()->addDays(max(1, $request->integer('days', 1)));
                } else {
                    $checkIn = Date::parse($request->string('check_in')->toString());
                    $checkOut = Date::parse($request->string('check_out')->toString());
                }

                $order = $createReservation->handle(new ReservationData(
                    facilityId: $facility->id,
                    checkIn: $checkIn,
                    checkOut: $checkOut,
                    guests: $request->integer('guests'),
                    customer: $customer,
                    activity: $activity,
                    otherFacilities: $otherFacilities,
                    arrivalTime: $arrivalTime,
                    departureTime: $departureTime,
                ));
            }
        } catch (BookingTooSoon) {
            // Same-day and very short-notice rentals are arranged with the managers directly.
            $whatsapp = app(SiteSettings::class)->contact()['whatsapp'];
            $contact = filled($whatsapp) ? " {$whatsapp}" : '';

            if ($english) {
                $message = "This start is too close: there is not enough time left to pay the down payment online. Please choose a later date or time, or contact the managers via WhatsApp{$contact} for a short-notice rental.";
            } elseif ($timed) {
                $message = "Waktu mulai terlalu dekat sehingga waktu untuk membayar DP secara online tidak cukup. Silakan pilih jam lain, atau hubungi pengelola via WhatsApp{$contact} untuk sewa mendadak.";
            } else {
                $message = "Tanggal check-in terlalu dekat sehingga waktu untuk membayar DP secara online tidak cukup. Silakan pilih tanggal lain, atau hubungi pengelola via WhatsApp{$contact} untuk sewa mendadak.";
            }

            return back()->withInput()->withErrors([$field => $message]);
        } catch (FacilityUnavailable) {
            return back()->withInput()->withErrors([
                $field => $english
                    ? 'The facility is not available on those dates, or the booking details are not valid.'
                    : 'Fasilitas tidak tersedia pada tanggal tersebut atau data reservasi tidak valid.',
            ]);
        } catch (PaymentNotPossible) {
            return back()->withInput()->withErrors([
                $field => $english
                    ? 'Payments cannot be processed right now. Please contact the managers.'
                    : 'Pembayaran belum dapat diproses saat ini. Silakan hubungi pengelola.',
            ]);
        }

        return to_route('orders.show', $order);
    }
}

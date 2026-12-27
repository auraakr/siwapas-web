<?php

namespace App\Domain\Payment\Enums;

/**
 * An entry in the history of one payment, shown to the managers and to the renter.
 */
enum PaymentEventType: string
{
    case ProofUploaded = 'proof_uploaded';
    case Verified = 'verified';
    case CashRecorded = 'cash_recorded';
    case Rejected = 'rejected';
    case Reopened = 'reopened';
    case ReasonChanged = 'reason_changed';

    public function label(): string
    {
        return match ($this) {
            self::ProofUploaded => 'Bukti pembayaran diunggah',
            self::Verified => 'Pembayaran diverifikasi',
            self::CashRecorded => 'Pembayaran tunai diterima petugas',
            self::Rejected => 'Pembayaran ditolak',
            self::Reopened => 'Verifikasi dibatalkan, pembayaran diperiksa ulang',
            self::ReasonChanged => 'Alasan penolakan diubah',
        };
    }

    /**
     * The tone shown next to the entry: success, danger, warning or gray.
     */
    public function color(): string
    {
        return match ($this) {
            self::Verified, self::CashRecorded => 'success',
            self::Rejected => 'danger',
            self::Reopened, self::ReasonChanged => 'warning',
            self::ProofUploaded => 'gray',
        };
    }
}

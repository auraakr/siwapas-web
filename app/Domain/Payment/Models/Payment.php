<?php

namespace App\Domain\Payment\Models;

use App\Domain\Payment\Enums\PaymentEventType;
use App\Domain\Payment\Enums\PaymentStatus;
use App\Domain\Payment\Enums\PaymentType;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $order_id
 * @property PaymentType $type
 * @property string $method
 * @property int|null $bank_account_id
 * @property list<array{type: string, name: string, account_number: string|null, account_holder: string|null, qris_url: string|null}>|null $bank_snapshot
 * @property int $expected_amount
 * @property PaymentStatus $status
 * @property int|null $verified_by
 * @property CarbonImmutable|null $verified_at
 * @property string|null $rejection_reason
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['order_id', 'type', 'method', 'bank_account_id', 'bank_snapshot', 'expected_amount', 'status', 'verified_by', 'verified_at', 'rejection_reason'])]
#[UseFactory(PaymentFactory::class)]

class Payment extends Model
{
    public const METHOD_TRANSFER = 'manual_transfer';

    public const METHOD_CASH = 'cash_on_site';

    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bank_snapshot' => 'array',
            'type' => PaymentType::class,
            'status' => PaymentStatus::class,
            'verified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<BankAccount, $this>
     */
    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(BankAccount::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /**
     * @return HasMany<PaymentEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(PaymentEvent::class)->orderBy('id');
    }

    /**
     * Write one entry of this payment's history; the note is shown to the renter too.
     */
    public function recordEvent(PaymentEventType $type, ?User $actor = null, ?string $note = null): PaymentEvent
    {
        return $this->events()->create(['type' => $type, 'actor_id' => $actor?->getKey(), 'note' => $note]);
    }

    /**
     * @return HasMany<PaymentProof, $this>
     */
    public function proofs(): HasMany
    {
        return $this->hasMany(PaymentProof::class);
    }
}

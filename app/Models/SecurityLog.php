<?php

namespace App\Models;

use App\Enums\SecurityEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Prunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One security-relevant event: a sign-in, a failed attempt, or a change to an admin account.
 *
 * @property int $id
 * @property SecurityEvent $event
 * @property int|null $user_id
 * @property string|null $email
 * @property int|null $actor_id
 * @property string|null $description
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property CarbonImmutable|null $created_at
 */
#[Fillable(['event', 'user_id', 'email', 'actor_id', 'description', 'ip_address', 'user_agent'])]
class SecurityLog extends Model
{
    use Prunable;

    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['event' => SecurityEvent::class];
    }

    /**
     * Old entries are removed after the retention period (config siwapas.security.log_retention_days).
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays((int) config('siwapas.security.log_retention_days')));
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}

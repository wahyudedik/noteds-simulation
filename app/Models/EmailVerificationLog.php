<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Audit trail entry for e-mail verification and account status changes.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $admin_id
 * @property string $action
 * @property string $source
 * @property string|null $email
 * @property string|null $notes
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class EmailVerificationLog extends Model
{
    /**
     * Known action identifiers.
     */
    public const ACTION_EMAIL_VERIFIED = 'email_verified';

    public const ACTION_EMAIL_REVOKED = 'email_revoked';

    public const ACTION_ACCOUNT_DEACTIVATED = 'account_deactivated';

    public const ACTION_ACCOUNT_ACTIVATED = 'account_activated';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'admin_id',
        'action',
        'source',
        'email',
        'notes',
        'ip_address',
        'user_agent',
    ];

    /**
     * The attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    /**
     * Get the target user of this log entry.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the administrator who performed the action.
     */
    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    /**
     * Limit the query to a specific action identifier.
     *
     * @param  Builder<EmailVerificationLog>  $query
     */
    public function scopeForAction(Builder $query, string $action): void
    {
        $query->where('action', $action);
    }
}

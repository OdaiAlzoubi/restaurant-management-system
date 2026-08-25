<?php

namespace App\Domains\QrSession\Models;

use App\Domains\QrSession\Enums\QrSessionStatus;
use App\Domains\Restaurant\Models\Branch;
use App\Domains\Restaurant\Models\DiningTable;
use App\Domains\Restaurant\Models\Restaurant;
use App\Shared\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class QrSession extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = QrSessionStatus::Active;

    public const STATUS_EXPIRED = QrSessionStatus::Expired;

    public const STATUS_CLOSED = QrSessionStatus::Closed;

    public const SESSION_COOKIE = 'rms_qr_session';

    protected $fillable = [
        'dining_table_id',
        'status',
        'party_size',
        'ip_address',
        'user_agent',
        'expires_at',
        'closed_at',
        'last_activity_at',
        'restaurant_id',
        'branch_id',
        'closed_by_user_id',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function restaurant(): BelongsTo
    {
        return $this->belongsTo(Restaurant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }

    public function tokens(): HasMany
    {
        return $this->hasMany(QrSessionToken::class, 'qr_session_id');
    }

    public function isActive(): bool
    {
        return $this->status === QrSessionStatus::Active
            && $this->expires_at !== null
            && $this->expires_at->isFuture();
    }

    protected function casts(): array
    {
        return [
            'party_size' => 'integer',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'status' => QrSessionStatus::class,
        ];
    }
}

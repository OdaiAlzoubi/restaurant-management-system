<?php

namespace App\Domains\QrSession\Models;

use App\Domains\Restaurant\Models\DiningTable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QrSession extends Model
{
    use HasFactory;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_EXPIRED = 'expired';

    public const STATUS_CLOSED = 'closed';

    public const SESSION_COOKIE = 'rms_qr_session';

    protected $fillable = [
        'dining_table_id',
        'session_token',
        'status',
        'party_size',
        'ip_address',
        'user_agent',
        'expires_at',
        'closed_at',
    ];

    public function table(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class, 'dining_table_id');
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->expires_at->isFuture();
    }

    protected function casts(): array
    {
        return [
            'party_size' => 'integer',
            'expires_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }
}

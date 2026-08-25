<?php

namespace App\Domains\QrSession\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QrSessionToken extends Model
{
    public const UPDATED_AT = null;

    protected $hidden = ['token_hash'];

    protected $fillable = [
        'qr_session_id',
        'token_hash',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(QrSession::class, 'qr_session_id');
    }
}

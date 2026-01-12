<?php

namespace App\Models;

use App\Enums\NotificationStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notification extends Model
{
    protected $fillable = [
        'transfer_id',
        'status',
        'attempts',
        'last_error',
        'notified_at',
    ];

    protected $casts = [
        'status' => NotificationStatusEnum::class,
        'notified_at' => 'datetime',
    ];

    public function transfer(): BelongsTo
    {
        return $this->belongsTo(Transfer::class);
    }
}

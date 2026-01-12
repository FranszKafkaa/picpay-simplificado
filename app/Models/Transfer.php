<?php

namespace App\Models;

use App\Enums\TransferStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Transfer extends Model
{
    protected $fillable = [
        'value',
        'payer_id',
        'payee_id',
        'status',
    ];

    protected $casts = [
        'status' => TransferStatusEnum::class,
    ];

    public function payer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payer_id');
    }

    public function payee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payee_id');
    }

    public function notification(): HasOne
    {
        return $this->hasOne(Notification::class);
    }
}

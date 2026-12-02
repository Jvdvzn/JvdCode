<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ErrorEventNote extends Model
{
    protected $fillable = ['error_event_id', 'user_id', 'body'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(ErrorEvent::class, 'error_event_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

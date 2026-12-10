<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventRegistration extends Model
{
    public const STATUSES = ['new', 'confirmed', 'attended', 'cancelled'];

    protected $fillable = ['event_id', 'name', 'phone', 'email', 'organization', 'locale', 'status', 'consent_at'];

    protected $casts = ['consent_at' => 'datetime'];

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }
}

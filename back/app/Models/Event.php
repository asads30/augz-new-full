<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Event extends Model
{
    public const TYPES = ['webinar', 'seminar', 'training', 'forum', 'meeting'];
    public const FORMATS = ['online', 'offline', 'hybrid'];
    public const TZ = 'Asia/Tashkent';

    protected $fillable = [
        'slug', 'title', 'summary', 'description', 'type', 'format', 'starts_at', 'ends_at', 'location',
        'online_url', 'recording_url', 'image', 'speakers', 'price', 'capacity',
        'registration_enabled', 'registration_deadline', 'is_active',
    ];

    protected $casts = [
        'title' => 'array', 'summary' => 'array', 'description' => 'array', 'location' => 'array', 'speakers' => 'array',
        'starts_at' => 'datetime', 'ends_at' => 'datetime', 'registration_deadline' => 'datetime',
        'registration_enabled' => 'boolean', 'is_active' => 'boolean', 'price' => 'integer', 'capacity' => 'integer',
    ];

    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class);
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true);
    }

    /** Конец события; если не указан — начало + 2 часа. */
    public function endsAt(): Carbon
    {
        return $this->ends_at ?? $this->starts_at->copy()->addHours(2);
    }

    public function isPast(): bool
    {
        return $this->endsAt()->isPast();
    }

    /** Заявки, которые занимают место (кроме отменённых). */
    public function takenSeats(): int
    {
        return $this->registrations()->where('status', '!=', 'cancelled')->count();
    }

    /** null — запись открыта; иначе код причины: disabled|closed|full. */
    public function registrationBlock(?int $taken = null): ?string
    {
        if (! $this->registration_enabled) return 'disabled';
        $deadline = $this->registration_deadline ?? $this->starts_at;
        if ($deadline->isPast() || $this->isPast()) return 'closed';
        if ($this->capacity && ($taken ?? $this->takenSeats()) >= $this->capacity) return 'full';
        return null;
    }

    public function t(string $field, string $loc = 'ru'): string
    {
        $v = $this->{$field} ?? [];
        return trim((string) ($v[$loc] ?? '')) ?: trim((string) ($v['ru'] ?? ''));
    }
}

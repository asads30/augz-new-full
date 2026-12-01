<?php

namespace App\Models\Shop;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    protected $table = 'shop_orders';

    protected $guarded = ['id'];

    protected $casts = [
        'has_physical'          => 'boolean',
        'has_digital'           => 'boolean',
        'paid_at'               => 'datetime',
        'expires_at'            => 'datetime',
        'delivery_data_at'      => 'datetime',
        'missing_data_alert_at' => 'datetime',
        'utm'                   => 'array',
        'lat'                   => 'float',
        'lng'                   => 'float',
    ];

    public const STATUSES = ['unpaid', 'paid_awaiting_data', 'new', 'shipped', 'ready_for_pickup', 'completed', 'cancelled'];

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(OrderEvent::class)->orderByDesc('id');
    }

    public function downloads(): HasMany
    {
        return $this->hasMany(DownloadLink::class)->orderByDesc('id');
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'manager_id');
    }

    public function isExpired(): bool
    {
        return $this->status === 'unpaid' && $this->expires_at->isPast();
    }
}

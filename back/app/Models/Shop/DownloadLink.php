<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DownloadLink extends Model
{
    protected $table = 'shop_download_links';
    public const UPDATED_AT = null;
    protected $guarded = ['id'];
    protected $casts = ['expires_at' => 'datetime', 'revoked' => 'boolean'];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function usable(): bool
    {
        return ! $this->revoked && $this->expires_at->isFuture() && $this->downloads < $this->max_downloads;
    }
}

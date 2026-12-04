<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderItem extends Model
{
    protected $table = 'shop_order_items';
    public $timestamps = false;
    protected $guarded = ['id'];
    protected $casts = ['is_digital' => 'boolean', 'price_original' => 'integer'];

    public function variant(): BelongsTo
    {
        return $this->belongsTo(Variant::class);
    }
}

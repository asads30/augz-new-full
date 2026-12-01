<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

class OrderEvent extends Model
{
    protected $table = 'shop_order_events';
    public const UPDATED_AT = null;
    protected $guarded = ['id'];
    protected $casts = ['data' => 'array'];
}

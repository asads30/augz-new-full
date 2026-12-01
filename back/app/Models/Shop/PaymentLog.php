<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

class PaymentLog extends Model
{
    protected $table = 'shop_payment_logs';
    public const UPDATED_AT = null;
    protected $guarded = ['id'];
    protected $casts = ['request' => 'array', 'response' => 'array'];
}

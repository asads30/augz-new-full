<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

class PaymeTransaction extends Model
{
    protected $table = 'shop_payme_transactions';
    public $timestamps = false;
    protected $guarded = ['id'];
}

<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

class ClickTransaction extends Model
{
    protected $table = 'shop_click_transactions';
    protected $guarded = ['id'];
}

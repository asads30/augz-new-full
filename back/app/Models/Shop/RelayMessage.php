<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

class RelayMessage extends Model
{
    protected $table = 'shop_relay_messages';
    public const UPDATED_AT = null;
    protected $guarded = ['id'];
}

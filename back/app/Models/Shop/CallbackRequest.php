<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

class CallbackRequest extends Model
{
    protected $table = 'shop_callback_requests';
    protected $guarded = ['id'];
    protected $casts = ['utm' => 'array', 'handled' => 'boolean'];
}

<?php

namespace App\Models\Shop;

use Illuminate\Database\Eloquent\Model;

class BotSession extends Model
{
    protected $table = 'shop_bot_sessions';
    protected $primaryKey = 'chat_id';
    public $incrementing = false;
    protected $guarded = [];
    protected $casts = ['data' => 'array'];
}

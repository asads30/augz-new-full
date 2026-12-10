<?php

namespace App\Models\Registry;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Сообщение «ошибка в данных» или запрос физлица на удаление своих данных. */
class ChangeRequest extends Model
{
    protected $table = 'registry_change_requests';

    const KINDS = ['error', 'removal'];
    const STATUSES = ['new', 'accepted', 'rejected'];

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class, 'member_id');
    }

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class, 'partner_id');
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}

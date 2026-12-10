<?php

namespace App\Models\Registry;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Журнал изменений карточек и статусов: кто, когда, что было и стало. */
class History extends Model
{
    protected $table = 'registry_history';

    public $timestamps = false;

    protected $guarded = ['id'];

    protected $casts = [
        'changes'    => 'array',
        'created_at' => 'datetime',
    ];

    /** Поля, значения которых в журнал не пишем (только факт изменения). */
    const SECRET = ['pinfl', 'pinfl_hash', 'personal_phone'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Для сравнения: пустые значения (null, '', []) равны друг другу, порядок ключей не важен,
     * служебные метки времени вложенных записей (документы партнёра) не считаются изменением.
     */
    private static function norm(mixed $v): mixed
    {
        if (! is_array($v)) return $v === '' ? null : $v;
        $out = [];
        foreach ($v as $k => $item) {
            if (in_array($k, ['updated_at', 'created_at', 'reminded_at'], true)) continue;
            $item = self::norm($item);
            if ($item === null) continue;
            $out[$k] = $item;
        }
        if (! $out) return null;
        if (! array_is_list($v)) ksort($out);
        return $out;
    }

    /** Записать разницу между старыми и новыми значениями модели. */
    public static function diff(string $type, int $id, array $before, array $after, ?int $userId, string $action = 'updated', ?string $comment = null): void
    {
        $changes = [];
        foreach ($after as $k => $v) {
            if (in_array($k, ['updated_at', 'created_at'], true)) continue;
            $old = $before[$k] ?? null;
            if (json_encode(self::norm($old)) === json_encode(self::norm($v))) continue;
            $changes[$k] = in_array($k, self::SECRET, true) ? ['***', '***'] : [$old, $v];
        }
        if (! $changes && ! $comment && $action === 'updated') return;
        self::create([
            'subject_type' => $type, 'subject_id' => $id, 'user_id' => $userId,
            'action' => $action, 'changes' => $changes ?: null, 'comment' => $comment,
        ]);
    }
}

<?php

namespace App\Models\Registry;

use Illuminate\Database\Eloquent\Model;

/** Справочники реестра на трёх языках. kind — один из KINDS, code — машинное значение. */
class Dictionary extends Model
{
    protected $table = 'registry_dictionaries';

    const KINDS = [
        'region', 'industry', 'specialization', 'membership_type', 'procurement_role',
        'platform', 'partner_type', 'document_kind', 'person_certificate', 'employees',
    ];

    protected $fillable = ['kind', 'code', 'name', 'sort_order', 'is_active'];

    protected $casts = [
        'name'       => 'array',
        'sort_order' => 'integer',
        'is_active'  => 'boolean',
    ];

    /** Все активные записи: [kind => [code => name]] — для подписей в ответах API. */
    private static ?array $cache = null;

    public static function map(): array
    {
        if (self::$cache !== null) return self::$cache;
        $map = [];
        foreach (self::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get() as $d) {
            $map[$d->kind][$d->code] = $d->name;
        }
        return self::$cache = $map;
    }

    /** Подпись значения справочника: {ru, uz, en} или null. */
    public static function label(string $kind, ?string $code): ?array
    {
        return $code === null ? null : (self::map()[$kind][$code] ?? null);
    }

    protected static function booted(): void
    {
        static::saved(fn () => self::$cache = null);
        static::deleted(fn () => self::$cache = null);
    }
}

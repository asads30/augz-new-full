<?php

namespace App\Models\Registry;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Член ассоциации: юрлицо (type=company) или физлицо (type=person).
 *
 * Публичная часть строится только через RegistryPresenter: служебные поля, ПИНФЛ, личный телефон,
 * взносы и согласия наружу не попадают никогда.
 */
class Member extends Model
{
    protected $table = 'registry_members';

    const TYPES = ['company', 'person'];
    const STATUSES = ['active', 'expired', 'suspended', 'excluded', 'draft'];
    /** Статусы, при которых карточка открывается на сайте (исключённые и черновики — нет). */
    const VISIBLE = ['active', 'expired', 'suspended'];
    const ROLES = ['supplier', 'customer', 'broker', 'consulting'];
    /** Поля физлица, которые публикуются только при отметке в согласии. */
    const CONSENT_FIELDS = ['photo', 'workplace', 'contacts'];

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $hidden = ['pinfl', 'pinfl_hash', 'personal_phone'];

    protected $casts = [
        'name'              => 'array',
        'short_name'        => 'array',
        'description'       => 'array',
        'certificates'      => 'array',
        'contacts'          => 'array',
        'industries_extra'  => 'array',
        'products'          => 'array',
        'procurement_roles' => 'array',
        'platforms'         => 'array',
        'consent_fields'    => 'array',
        'contact_person'    => 'array',
        'fees'              => 'array',
        'joined_at'         => 'date',
        'expires_at'        => 'date',
        'consent_date'      => 'date',
        'reminded_30_at'    => 'date',
        'reminded_7_at'     => 'date',
        'council_member'    => 'boolean',
        'head_public'       => 'boolean',
        'consent_indexing'  => 'boolean',
        'founded_year'      => 'integer',
        'experience_years'  => 'integer',
        'pinfl'             => 'encrypted',
        'personal_phone'    => 'encrypted',
    ];

    public function workplaceMember(): BelongsTo
    {
        return $this->belongsTo(self::class, 'workplace_member_id');
    }

    /** Статус с учётом срока: «действующий», у которого срок прошёл, — уже «истёк» (даже до ночной задачи). */
    public function effectiveStatus(): string
    {
        if ($this->status === 'active' && $this->expires_at && $this->expires_at->lt(Carbon::today())) {
            return 'expired';
        }
        return $this->status;
    }

    public function isCompany(): bool
    {
        return $this->type === 'company';
    }

    /** Карточка открывается на сайте. Физлицо — только с загруженным согласием. */
    public function isPublic(): bool
    {
        if (! in_array($this->effectiveStatus(), self::VISIBLE, true)) return false;
        return $this->isCompany() || (bool) $this->consent_file;
    }

    /** Поле физлица разрешено к публикации согласием. */
    public function consents(string $field): bool
    {
        return in_array($field, $this->consent_fields ?? [], true);
    }

    public function scopeOfType(Builder $q, string $type): Builder
    {
        return $q->where('type', $type);
    }

    /** Действующие с учётом срока. */
    public function scopeCurrentlyActive(Builder $q): Builder
    {
        return $q->where('status', 'active')
            ->where(fn ($w) => $w->whereNull('expires_at')->orWhere('expires_at', '>=', Carbon::today()));
    }

    /** То, что вообще может быть на сайте: юрлица любых видимых статусов, физлица — с согласием. */
    public function scopePublished(Builder $q): Builder
    {
        return $q->whereIn('status', ['active', 'expired', 'suspended'])
            ->where(fn ($w) => $w->where('type', 'company')->orWhereNotNull('consent_file'));
    }

    public static function pinflHash(string $pinfl): string
    {
        return hash_hmac('sha256', preg_replace('/\D/', '', $pinfl), (string) config('app.key'));
    }

    /** Следующий номер свидетельства DXU-<год>-<NNNN>; нумерация общая для юрлиц и физлиц, по году. */
    public static function nextCertificateNumber(?int $year = null): string
    {
        $year ??= (int) date('Y');
        $prefix = "DXU-{$year}-";
        $last = self::where('certificate_number', 'like', $prefix.'%')
            ->lockForUpdate()
            ->pluck('certificate_number')
            ->map(fn ($n) => (int) substr($n, strlen($prefix)))
            ->max() ?? 0;
        return $prefix.str_pad((string) ($last + 1), 4, '0', STR_PAD_LEFT);
    }

    /** «dxu 2026 153», «DXU-2026-0153» → DXU-2026-0153; иначе null. */
    public static function normalizeNumber(string $s): ?string
    {
        if (! preg_match('/^\s*DXU[\s\-_]*(\d{4})[\s\-_]*(\d{1,6})\s*$/iu', $s, $m)) return null;
        return sprintf('DXU-%s-%s', $m[1], str_pad(ltrim($m[2], '0') ?: '0', 4, '0', STR_PAD_LEFT));
    }

    /** Адрес карточки из латинского названия (uz → en → ru транслитом), уникальный. */
    public static function makeSlug(array $name, ?int $exceptId = null): string
    {
        $base = Str::slug($name['uz'] ?? '') ?: Str::slug($name['en'] ?? '') ?: Str::slug(Str::ascii($name['ru'] ?? '')) ?: 'member';
        $base = Str::limit($base, 120, '');
        $slug = $base;
        $i = 2;
        while (self::where('slug', $slug)->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }

    /** Ночная задача: срок прошёл → «Истёк». Возвращает число изменённых. */
    public static function expireOverdue(): int
    {
        $ids = self::where('status', 'active')->whereNotNull('expires_at')->where('expires_at', '<', Carbon::today())->pluck('id');
        if ($ids->isEmpty()) return 0;
        DB::transaction(function () use ($ids) {
            self::whereIn('id', $ids)->update(['status' => 'expired', 'updated_at' => now()]);
            foreach ($ids as $id) {
                History::create([
                    'subject_type' => 'member', 'subject_id' => $id, 'action' => 'status',
                    'changes' => ['status' => ['active', 'expired']], 'comment' => 'Срок членства истёк (автоматически)',
                ]);
            }
        });
        return $ids->count();
    }
}

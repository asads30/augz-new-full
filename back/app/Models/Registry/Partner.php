<?php

namespace App\Models\Registry;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/** Партнёр ассоциации: организация, с которой подписан меморандум, соглашение или договор. */
class Partner extends Model
{
    protected $table = 'registry_partners';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    protected $casts = [
        'name'         => 'array',
        'about'        => 'array',
        'responsible'  => 'array',
        'is_published' => 'boolean',
        'show_on_home' => 'boolean',
        'sort_order'   => 'integer',
    ];

    public function documents(): HasMany
    {
        return $this->hasMany(PartnerDocument::class, 'partner_id')->orderByDesc('signed_at');
    }

    /**
     * Сводный статус партнёра по документам:
     * active — есть действующий; expired — все истекли (показывается «Сотрудничество в 2024–2025»);
     * terminated — все расторгнуты (на сайте скрыт).
     */
    public function cooperationStatus(): string
    {
        $statuses = $this->documents->map(fn ($d) => $d->status());
        if ($statuses->contains('active')) return 'active';
        if ($statuses->contains('expired')) return 'expired';
        return $statuses->isEmpty() ? 'active' : 'terminated';
    }

    /** Годы сотрудничества: [первый год подписания, последний год действия]. */
    public function cooperationYears(): array
    {
        $docs = $this->documents->filter(fn ($d) => ! $d->terminated);
        if ($docs->isEmpty()) return [];
        $from = (int) $docs->min(fn ($d) => $d->signed_at->year);
        $to = (int) $docs->max(fn ($d) => ($d->valid_until ?? $d->signed_at)->year);
        return [$from, $to];
    }

    /** Видна на сайте: опубликована, есть логотип и не все документы расторгнуты. */
    public function isPublic(): bool
    {
        return $this->is_published && $this->logo && $this->cooperationStatus() !== 'terminated';
    }

    public static function makeSlug(array $name, ?int $exceptId = null): string
    {
        $base = Str::slug($name['uz'] ?? '') ?: Str::slug($name['en'] ?? '') ?: Str::slug(Str::ascii($name['ru'] ?? '')) ?: 'partner';
        $base = Str::limit($base, 120, '');
        $slug = $base;
        $i = 2;
        while (self::where('slug', $slug)->when($exceptId, fn ($q) => $q->where('id', '!=', $exceptId))->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }
        return $slug;
    }
}

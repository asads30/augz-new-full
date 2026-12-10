<?php

namespace App\Services\Registry;

use App\Models\Registry\Dictionary;
use App\Models\Registry\Member;
use App\Models\Registry\Partner;
use App\Models\Registry\PartnerDocument;

/**
 * Единственное место, где решается, что из реестра видно публично.
 * Перечисляем разрешённые поля явно (белый список): новое поле в таблице не утечёт само.
 */
class Presenter
{
    private static function dict(string $kind, ?string $code): ?array
    {
        if (! $code) return null;
        return ['code' => $code, 'name' => Dictionary::label($kind, $code) ?? ['ru' => $code, 'uz' => $code, 'en' => $code]];
    }

    private static function dicts(string $kind, ?array $codes): array
    {
        return array_values(array_filter(array_map(fn ($c) => self::dict($kind, $c), $codes ?? [])));
    }

    private static function date($d): ?string
    {
        return $d?->toDateString();
    }

    /** Контакты без пустых значений. */
    private static function contacts(?array $c, array $keys): ?array
    {
        $out = array_filter(array_intersect_key($c ?? [], array_flip($keys)), fn ($v) => filled($v));
        return $out ?: null;
    }

    public static function membership(Member $m): array
    {
        return [
            'status'             => $m->effectiveStatus(),
            'certificate_number' => $m->certificate_number,
            'membership_type'    => self::dict('membership_type', $m->membership_type),
            'joined_at'          => self::date($m->joined_at),
            'expires_at'         => self::date($m->expires_at),
            'council_member'     => $m->council_member,
        ];
    }

    /** Карточка в списке (короткая). */
    public static function memberListItem(Member $m): array
    {
        $base = [
            'type'   => $m->type,
            'slug'   => $m->slug,
            'name'   => $m->name,
            'region' => self::dict('region', $m->region),
        ] + self::membership($m);

        if ($m->isCompany()) {
            return $base + [
                'short_name' => $m->short_name,
                'logo'       => $m->image,
                'inn'        => $m->inn,
                'industry'   => self::dict('industry', $m->industry),
            ];
        }
        return $base + [
            'photo'          => $m->consents('photo') ? $m->image : null,
            'specialization' => self::dict('specialization', $m->specialization),
            'certificates'   => array_values(array_map(fn ($c) => ['name' => $c['name'] ?? ''], $m->certificates ?? [])),
        ];
    }

    /** Полная публичная карточка. */
    public static function memberCard(Member $m): array
    {
        $item = self::memberListItem($m);
        if ($m->isCompany()) {
            return $item + [
                'legal_form'        => $m->legal_form,
                'industries_extra'  => self::dicts('industry', $m->industries_extra),
                'okved'             => $m->okved,
                'legal_address'     => $m->legal_address,
                'founded_year'      => $m->founded_year,
                'employees'         => self::dict('employees', $m->employees),
                'head'              => $m->head_public && $m->head_name ? ['name' => $m->head_name, 'position' => $m->head_position] : null,
                'description'       => $m->description,
                'products'          => $m->products ?? [],
                'procurement_roles' => self::dicts('procurement_role', $m->procurement_roles),
                'platforms'         => self::dicts('platform', $m->platforms),
                'certificates'      => array_values(array_map(fn ($c) => array_intersect_key($c, array_flip(['name', 'number', 'valid_until'])), $m->certificates ?? [])),
                'contacts'          => self::contacts($m->contacts, ['phone', 'email', 'website', 'telegram']),
                'indexable'         => $m->effectiveStatus() !== 'excluded',
                'updated_at'        => $m->updated_at?->toIso8601String(),
            ];
        }

        $workplace = null;
        if ($m->consents('workplace') && ($m->workplace || $m->workplace_member_id)) {
            $wm = $m->workplaceMember;
            $workplace = [
                'name'     => $m->workplace,
                'position' => $m->position,
                'member'   => $wm && $wm->isPublic() ? ['slug' => $wm->slug, 'name' => $wm->name] : null,
            ];
        }
        return $item + [
            'about'            => $m->description,
            'experience_years' => $m->experience_years,
            'certificates'     => array_values(array_map(fn ($c) => array_intersect_key($c, array_flip(['name', 'issuer', 'year'])), $m->certificates ?? [])),
            'workplace'        => $workplace,
            'contacts'         => $m->consents('contacts') ? self::contacts($m->contacts, ['email', 'telegram', 'linkedin']) : null,
            'indexable'        => $m->consent_indexing,
            'updated_at'       => $m->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Ответ проверки свидетельства / ИНН. Говорит правду при любом статусе, но не раскрывает лишнего:
     * исключённые и черновики — «не является членом», без названия.
     */
    public static function verification(?Member $m): array
    {
        if (! $m || in_array($m->effectiveStatus(), ['excluded', 'draft'], true)) {
            return ['found' => false, 'status' => 'not_member'];
        }
        // физлицо без согласия на публикацию: статус подтверждаем, имя и ссылку не показываем
        $public = $m->isPublic();
        return [
            'found'              => true,
            'type'               => $m->type,
            'status'             => $m->effectiveStatus(),
            'certificate_number' => $m->certificate_number,
            'joined_at'          => self::date($m->joined_at),
            'expires_at'         => self::date($m->expires_at),
            'name'               => $public ? $m->name : null,
            'slug'               => $public ? $m->slug : null,
        ];
    }

    public static function partnerDocument(PartnerDocument $d): array
    {
        return [
            'id'          => $d->id,
            'kind'        => self::dict('document_kind', $d->kind),
            'number'      => $d->number,
            'signed_at'   => self::date($d->signed_at),
            'valid_until' => self::date($d->valid_until),
            'subject'     => $d->subject,
            'status'      => $d->status(),
            'photo'       => $d->photo,
            'news_url'    => $d->news_url,
            'scan_url'    => $d->scan_public && $d->scan_path ? url("/api/registry/partner-documents/{$d->id}/scan") : null,
        ];
    }

    public static function partnerListItem(Partner $p): array
    {
        $latest = $p->documents->first(fn ($d) => ! $d->terminated);
        return [
            'slug'         => $p->slug,
            'name'         => $p->name,
            'logo'         => $p->logo,
            'partner_type' => self::dict('partner_type', $p->partner_type),
            'status'       => $p->cooperationStatus(),
            'years'        => $p->cooperationYears(),
            'latest'       => $latest ? ['kind' => self::dict('document_kind', $latest->kind), 'year' => $latest->signed_at->year] : null,
        ];
    }

    public static function partnerCard(Partner $p): array
    {
        return self::partnerListItem($p) + [
            'country'   => $p->country,
            'about'     => $p->about,
            'website'   => $p->website,
            'documents' => $p->documents->filter(fn ($d) => ! $d->terminated)->map(fn ($d) => self::partnerDocument($d))->values(),
        ];
    }
}

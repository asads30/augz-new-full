<?php

namespace App\Http\Controllers\Api\Registry;

use App\Http\Controllers\Controller;
use App\Models\Registry\ChangeRequest;
use App\Models\Registry\Dictionary;
use App\Models\Registry\Member;
use App\Models\Registry\Partner;
use App\Models\Registry\PartnerDocument;
use App\Services\Registry\Notifier;
use App\Services\Registry\Presenter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Публичная часть реестра: /api/registry/* */
class RegistryController extends Controller
{
    private const PUBLIC_DICTS = ['region', 'industry', 'specialization', 'membership_type', 'procurement_role', 'platform', 'partner_type', 'document_kind', 'person_certificate'];

    /** Справочники, счётчики для вкладок и дата обновления. */
    public function meta(): JsonResponse
    {
        $dicts = [];
        foreach (Dictionary::map() as $kind => $items) {
            if (! in_array($kind, self::PUBLIC_DICTS, true)) continue;
            foreach ($items as $code => $name) $dicts[$kind][] = ['code' => $code, 'name' => $name];
        }

        $active = Member::currentlyActive()->published();
        $partners = Partner::with('documents')->where('is_published', true)->whereNotNull('logo')->get()->filter->isPublic();
        $updated = max(
            (string) Member::published()->max('updated_at'),
            (string) Partner::where('is_published', true)->max('updated_at'),
        );

        return response()->json([
            'dictionaries' => $dicts,
            'counts' => [
                'companies'  => (clone $active)->where('type', 'company')->count(),
                'people'     => (clone $active)->where('type', 'person')->count(),
                'partners'   => $partners->count(),
                'regions'    => (clone $active)->whereNotNull('region')->distinct()->count('region'),
                'industries' => (clone $active)->where('type', 'company')->whereNotNull('industry')->distinct()->count('industry'),
            ],
            // сколько действующих компаний в каждой отрасли / регионе — для страниц отраслей и регионов
            'facets' => [
                'industry' => self::facet('industry'),
                'region'   => self::facet('region'),
            ],
            'updated_at' => $updated ? substr($updated, 0, 10) : null,
            'public'     => (bool) config('registry.public'),
        ]);
    }

    /** {код: число действующих компаний}; доп. отрасли тоже считаются. */
    private static function facet(string $col): array
    {
        $q = Member::currentlyActive()->published()->where('type', 'company');
        $out = (clone $q)->whereNotNull($col)->select($col, DB::raw('count(*) as n'))->groupBy($col)->pluck('n', $col)->map(fn ($n) => (int) $n)->all();
        if ($col === 'industry') {
            foreach ((clone $q)->whereNotNull('industries_extra')->get(['industry', 'industries_extra']) as $m) {
                foreach (array_diff($m->industries_extra ?? [], [$m->industry]) as $code) $out[$code] = ($out[$code] ?? 0) + 1;
            }
        }
        arsort($out);
        return $out;
    }

    /** Общий конструктор списка: поиск, фильтры, статус, сортировка. */
    private function listQuery(Request $r, string $type): Builder
    {
        $q = Member::ofType($type)->published();

        // по умолчанию только действующие; у юрлиц — галочка «Показать приостановленные»
        if ($type === 'company' && $r->boolean('suspended')) {
            $q->where(fn ($w) => $w->where(fn ($a) => $a->currentlyActive())->orWhere('status', 'suspended'));
        } else {
            $q->currentlyActive();
        }

        $codes = fn (string $key) => array_values(array_filter(explode(',', (string) $r->query($key, ''))));

        if ($search = trim((string) $r->query('q', ''))) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], mb_substr($search, 0, 100)).'%';
            $q->where(function ($w) use ($like, $type, $search) {
                // jsonb::text раскрывает \uXXXX — поиск по кириллице работает
                $w->whereRaw('CAST(name AS jsonb)::text ILIKE ?', [$like]);
                if ($type === 'company') {
                    $w->orWhereRaw('CAST(short_name AS jsonb)::text ILIKE ?', [$like])
                        ->orWhereRaw('CAST(products AS jsonb)::text ILIKE ?', [$like]);
                    if (preg_match('/^\d{3,9}$/', $search)) $w->orWhere('inn', 'like', $search.'%');
                } else {
                    $specs = collect(Dictionary::map()['specialization'] ?? [])
                        ->filter(fn ($n) => collect($n)->contains(fn ($v) => mb_stripos((string) $v, $search) !== false))->keys()->all();
                    if ($specs) $w->orWhereIn('specialization', $specs);
                }
            });
        }

        if ($region = $codes('region')) $q->whereIn('region', $region);

        if ($type === 'company') {
            if ($industries = $codes('industry')) {
                $q->where(function ($w) use ($industries) {
                    $w->whereIn('industry', $industries);
                    foreach ($industries as $code) $w->orWhereRaw('CAST(industries_extra AS jsonb) @> ?::jsonb', [json_encode([$code])]);
                });
            }
            if ($roles = $codes('role')) {
                $q->where(function ($w) use ($roles) {
                    foreach ($roles as $code) $w->orWhereRaw('CAST(procurement_roles AS jsonb) @> ?::jsonb', [json_encode([$code])]);
                });
            }
        } else {
            if ($specs = $codes('specialization')) $q->whereIn('specialization', $specs);
            if ($certs = $codes('certificate')) {
                $q->where(function ($w) use ($certs) {
                    foreach ($certs as $code) $w->orWhereRaw('CAST(certificates AS jsonb) @> ?::jsonb', [json_encode([['code' => $code]])]);
                });
            }
        }

        $lang = in_array($r->query('lang'), ['uz', 'en'], true) ? $r->query('lang') : 'ru';
        if ($r->query('sort') === 'joined') {
            $q->orderByDesc('joined_at')->orderBy('id');
        } else {
            // по короткому названию («Ракам Софт», а не «ООО «Ракам Софт»»), у физлиц — по ФИО
            $q->orderByRaw("lower(coalesce(nullif(short_name->>'{$lang}', ''), nullif(short_name->>'ru', ''), nullif(name->>'{$lang}', ''), name->>'ru'))")->orderBy('id');
        }
        return $q;
    }

    private function list(Request $r, string $type): JsonResponse
    {
        $per = min(48, max(6, (int) $r->query('per_page', 24)));
        $page = $this->listQuery($r, $type)->paginate($per);
        return response()->json([
            'data' => collect($page->items())->map(fn ($m) => Presenter::memberListItem($m))->values(),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $per],
        ]);
    }

    public function companies(Request $r): JsonResponse
    {
        return $this->list($r, 'company');
    }

    public function people(Request $r): JsonResponse
    {
        return $this->list($r, 'person');
    }

    private function findPublic(string $type, string $slug): Member
    {
        $m = Member::ofType($type)->where('slug', $slug)->first();
        abort_unless($m && $m->isPublic(), 404, 'Not found');
        return $m;
    }

    public function company(string $slug): JsonResponse
    {
        $m = $this->findPublic('company', $slug);
        $related = $m->industry ? Member::ofType('company')->published()->currentlyActive()
            ->where('id', '!=', $m->id)->where('industry', $m->industry)
            ->inRandomOrder()->limit(6)->get()->map(fn ($x) => Presenter::memberListItem($x)) : [];
        return response()->json(['data' => Presenter::memberCard($m), 'related' => $related]);
    }

    public function person(string $slug): JsonResponse
    {
        $m = $this->findPublic('person', $slug);
        return response()->json(['data' => Presenter::memberCard($m->load('workplaceMember'))]);
    }

    /** Номер свидетельства в каноническом виде: «dxu 2026 153» → DXU-2026-0153. */
    private static function normalizeNumber(string $s): ?string
    {
        return Member::normalizeNumber($s);
    }

    /**
     * Проверка членства. Юрлицо — по ИНН (ровно 9 цифр) или номеру; физлицо (type=person) — только по номеру.
     * Только точное совпадение; лимит 30 запросов в минуту с IP (маршрут).
     */
    public function check(Request $r): JsonResponse
    {
        $q = trim((string) $r->query('q', ''));
        $type = $r->query('type');
        $member = null;
        if (preg_match('/^\d{9}$/', $q) && $type !== 'person') {
            $member = Member::ofType('company')->where('inn', $q)->orderByRaw("status = 'active' desc")->orderByDesc('expires_at')->first();
        } elseif ($num = self::normalizeNumber($q)) {
            $member = Member::where('certificate_number', $num)->when(in_array($type, Member::TYPES, true), fn ($w) => $w->where('type', $type))->first();
        } else {
            return response()->json(['found' => false, 'status' => 'invalid'], 422);
        }
        return response()->json(Presenter::verification($member));
    }

    public function verify(string $number): JsonResponse
    {
        $num = self::normalizeNumber($number);
        $member = $num ? Member::where('certificate_number', $num)->first() : null;
        return response()->json(Presenter::verification($member) + ['number' => $num ?? $number]);
    }

    /** QR-код на страницу проверки /verify/{номер} (для карточки и печатного свидетельства). */
    public function qr(string $number)
    {
        $num = self::normalizeNumber($number);
        abort_unless($num && Member::where('certificate_number', $num)->whereNotIn('status', ['draft', 'excluded'])->exists(), 404);
        $svg = \App\Services\Shop\QrService::svg(rtrim(config('registry.site_url'), '/').'/verify/'.$num);
        return response($svg, 200, ['Content-Type' => 'image/svg+xml', 'Cache-Control' => 'public, max-age=86400']);
    }

    /** Адреса карточек для sitemap.xml: юрлица (видимые), физлица — только с согласием на индексацию, партнёры. */
    public function sitemap(): JsonResponse
    {
        if (! config('registry.public')) {
            return response()->json(['public' => false, 'companies' => [], 'people' => [], 'partners' => [], 'industries' => [], 'regions' => []]);
        }
        $members = Member::published()->get(['id', 'type', 'slug', 'status', 'expires_at', 'consent_file', 'consent_indexing', 'updated_at'])
            ->filter(fn ($m) => $m->isPublic() && ($m->isCompany() || $m->consent_indexing));
        return response()->json([
            'companies' => $members->where('type', 'company')->map(fn ($m) => ['slug' => $m->slug, 'updated_at' => $m->updated_at?->toIso8601String()])->values(),
            'people'    => $members->where('type', 'person')->map(fn ($m) => ['slug' => $m->slug, 'updated_at' => $m->updated_at?->toIso8601String()])->values(),
            'partners'  => $this->publicPartners()->map(fn ($p) => ['slug' => $p->slug, 'updated_at' => $p->updated_at?->toIso8601String()])->values(),
            // страницы отраслей и регионов — только где есть действующие компании
            'industries' => array_keys(self::facet('industry')),
            'regions'    => array_keys(self::facet('region')),
            'public'     => true,
        ]);
    }

    /* ------------------------------ партнёры ------------------------------ */

    private function publicPartners(): \Illuminate\Support\Collection
    {
        return Partner::with('documents')->where('is_published', true)->whereNotNull('logo')
            ->orderBy('sort_order')->orderByDesc('id')->get()->filter->isPublic()->values();
    }

    public function partners(Request $r): JsonResponse
    {
        $list = $this->publicPartners();
        if (($type = $r->query('type')) && $type !== 'all') $list = $list->where('partner_type', $type)->values();
        if ($search = mb_strtolower(trim((string) $r->query('q', '')))) {
            $list = $list->filter(fn ($p) => collect($p->name)->contains(fn ($v) => mb_stripos((string) $v, $search) !== false))->values();
        }
        return response()->json(['data' => $list->map(fn ($p) => Presenter::partnerListItem($p))]);
    }

    /** Лента на главной: отмеченные «Показывать на главной» с действующим документом. */
    public function partnersHome(): JsonResponse
    {
        // пока реестр скрыт — на главной остаются логотипы из настроек страницы
        if (! config('registry.public')) return response()->json(['data' => []]);
        $list = $this->publicPartners()->filter(fn ($p) => $p->show_on_home && $p->cooperationStatus() === 'active')->values();
        return response()->json(['data' => $list->map(fn ($p) => ['slug' => $p->slug, 'name' => $p->name, 'logo' => $p->logo])]);
    }

    public function partner(string $slug): JsonResponse
    {
        $p = Partner::with('documents')->where('slug', $slug)->first();
        abort_unless($p && $p->isPublic(), 404, 'Not found');
        return response()->json(['data' => Presenter::partnerCard($p)]);
    }

    /** Скан документа — только если отмечен «публичный». Файл хранится вне публичной папки. */
    public function documentScan(PartnerDocument $document): StreamedResponse
    {
        abort_unless($document->scan_public && $document->scan_path && $document->partner?->isPublic(), 404);
        $disk = Storage::disk('local');
        abort_unless($disk->exists($document->scan_path), 404);
        return $disk->response($document->scan_path, "document-{$document->id}.pdf", ['Content-Type' => 'application/pdf']);
    }

    /* ------------------------------ заявки ------------------------------ */

    /** «Сообщить об ошибке в данных» / запрос на удаление своих данных (физлицо). */
    public function report(Request $r): JsonResponse
    {
        $d = $r->validate([
            'subject' => ['required', 'in:company,person,partner'],
            'slug'    => ['required', 'string', 'max:160'],
            'kind'    => ['nullable', 'in:error,removal'],
            'message' => ['required', 'string', 'min:5', 'max:2000'],
            'contact' => ['required', 'string', 'max:200'],
            'website' => ['prohibited'], // ловушка для ботов
        ]);
        $member = $partner = null;
        if ($d['subject'] === 'partner') {
            $partner = Partner::where('slug', $d['slug'])->firstOrFail();
        } else {
            $member = Member::ofType($d['subject'])->where('slug', $d['slug'])->firstOrFail();
        }
        $kind = ($d['kind'] ?? 'error') === 'removal' && $member && ! $member->isCompany() ? 'removal' : 'error';
        $req = ChangeRequest::create([
            'member_id' => $member?->id, 'partner_id' => $partner?->id, 'kind' => $kind,
            'message' => $d['message'], 'contact' => $d['contact'],
        ]);

        $name = ($member ?? $partner)->name['ru'] ?? '';
        $title = $kind === 'removal' ? '🗑 Запрос на удаление данных' : '✏️ Ошибка в данных реестра';
        Notifier::send(implode("\n", [
            "<b>{$title}</b> #{$req->id}",
            Notifier::esc($name).($member ? ' · '.Notifier::esc($member->certificate_number) : ''),
            '',
            Notifier::esc($d['message']),
            '',
            'Контакт: '.Notifier::esc($d['contact']),
            rtrim(config('registry.admin_url'), '/').'/registry/requests',
        ]));

        return response()->json(['ok' => true, 'id' => $req->id], 201);
    }
}

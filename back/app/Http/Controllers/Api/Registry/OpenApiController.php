<?php

namespace App\Http\Controllers\Api\Registry;

use App\Http\Controllers\Controller;
use App\Models\Registry\Member;
use App\Services\Registry\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * Открытый JSON-API реестра (v1) для площадок и партнёров. Только публичные данные (Presenter).
 * Физлица — только те, кто дал согласие на индексацию (широкое распространение).
 */
class OpenApiController extends Controller
{
    public function members(Request $r): JsonResponse
    {
        $d = $r->validate([
            'type'          => ['nullable', Rule::in(Member::TYPES)],
            'status'        => ['nullable', Rule::in(['active', 'all'])],
            'updated_since' => ['nullable', 'date'],
            'per_page'      => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);
        $q = Member::published()->with('workplaceMember')
            ->where(fn ($w) => $w->where('type', 'company')->orWhere('consent_indexing', true))
            ->when($d['type'] ?? null, fn ($w, $t) => $w->where('type', $t))
            ->when(($d['status'] ?? 'active') === 'active', fn ($w) => $w->currentlyActive())
            ->when($d['updated_since'] ?? null, fn ($w, $s) => $w->where('updated_at', '>=', Carbon::parse($s)))
            ->orderBy('id');
        $page = $q->paginate($d['per_page'] ?? 100);
        return response()->json([
            'data' => collect($page->items())->map(fn (Member $m) => self::item($m))->values(),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'generated_at' => now()->toIso8601String()],
        ]);
    }

    public function member(string $number): JsonResponse
    {
        $num = Member::normalizeNumber($number);
        $m = $num ? Member::published()->where('certificate_number', $num)
            ->where(fn ($w) => $w->where('type', 'company')->orWhere('consent_indexing', true))->first() : null;
        abort_unless($m, 404);
        return response()->json(self::item($m));
    }

    /** Проверка: ?inn=… (юрлицо) или ?number=DXU-…; ответ как у /registry/check. */
    public function check(Request $r): JsonResponse
    {
        $inn = preg_replace('/\D/', '', (string) $r->query('inn', ''));
        $num = Member::normalizeNumber((string) $r->query('number', ''));
        if (strlen($inn) === 9) {
            $m = Member::ofType('company')->where('inn', $inn)->orderByRaw("status = 'active' desc")->orderByDesc('expires_at')->first();
        } elseif ($num) {
            $m = Member::where('certificate_number', $num)->first();
        } else {
            return response()->json(['message' => 'Укажите inn (9 цифр) или number (DXU-ГГГГ-NNNN)'], 422);
        }
        $res = Presenter::verification($m);
        // имя физлица — только при согласии на индексацию
        if ($m && $m->type === 'person' && ! $m->consent_indexing) $res['name'] = $res['slug'] = null;
        return response()->json($res);
    }

    private static function item(Member $m): array
    {
        $site = rtrim((string) config('registry.site_url'), '/');
        $card = Presenter::memberCard($m);
        unset($card['indexable']);
        return $card + [
            'url'        => $site.'/members/'.($m->type === 'company' ? 'companies' : 'people').'/'.$m->slug,
            'verify_url' => $site.'/verify/'.$m->certificate_number,
        ];
    }
}

<?php

namespace App\Http\Controllers\Api\Admin\Registry;

use App\Http\Controllers\Controller;
use App\Models\Registry\ChangeRequest;
use App\Models\Registry\Dictionary;
use App\Models\Registry\Member;
use App\Models\Registry\PartnerDocument;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Справочники, заявки на изменения и отчёты реестра. */
class MiscController extends Controller
{
    /* ------------------------------ справочники ------------------------------ */

    public function dictionaries(): JsonResponse
    {
        $rows = Dictionary::orderBy('kind')->orderBy('sort_order')->orderBy('id')->get();
        return response()->json(['data' => $rows, 'kinds' => Dictionary::KINDS]);
    }

    public function storeDictionary(Request $r): JsonResponse
    {
        return $this->saveDictionary($r, null);
    }

    private function saveDictionary(Request $r, ?Dictionary $dictionary): JsonResponse
    {
        $d = $r->validate([
            'kind'       => ['required', Rule::in(Dictionary::KINDS)],
            'code'       => ['required', 'regex:/^[a-z0-9+\-]+$/', 'max:64',
                Rule::unique('registry_dictionaries')->where('kind', $r->input('kind'))->ignore($dictionary?->id)],
            'name'       => ['required', 'array'],
            'name.ru'    => ['required', 'string', 'max:200'],
            'name.uz'    => ['nullable', 'string', 'max:200'],
            'name.en'    => ['nullable', 'string', 'max:200'],
            'sort_order' => ['nullable', 'integer'],
            'is_active'  => ['boolean'],
        ]);
        // код уже используется в карточках — менять его нельзя, только название
        if ($dictionary && $dictionary->code !== $d['code']) unset($d['code']);
        $d['sort_order'] ??= (int) Dictionary::where('kind', $d['kind'])->max('sort_order') + 1;
        $row = $dictionary ? tap($dictionary)->update($d) : Dictionary::create($d);
        return response()->json($row, $dictionary ? 200 : 201);
    }

    public function updateDictionary(Request $r, Dictionary $dictionary): JsonResponse
    {
        return $this->saveDictionary($r, $dictionary);
    }

    /** Удалять нельзя, если значение используется — тогда только «выключить». */
    public function destroyDictionary(Dictionary $dictionary): JsonResponse
    {
        $col = match ($dictionary->kind) {
            'region' => 'region', 'industry' => 'industry', 'specialization' => 'specialization',
            'membership_type' => 'membership_type', 'employees' => 'employees', default => null,
        };
        $used = $col && Member::where($col, $dictionary->code)->exists();
        if ($dictionary->kind === 'partner_type') $used = \App\Models\Registry\Partner::where('partner_type', $dictionary->code)->exists();
        if ($dictionary->kind === 'document_kind') $used = PartnerDocument::where('kind', $dictionary->code)->exists();
        if ($used) return response()->json(['message' => 'Значение используется в карточках — выключите его вместо удаления'], 422);
        $dictionary->delete();
        return response()->json(['ok' => true]);
    }

    /* ------------------------------ заявки ------------------------------ */

    public function requests(Request $r): JsonResponse
    {
        $rows = ChangeRequest::with(['member:id,type,slug,name,certificate_number', 'partner:id,slug,name', 'handler:id,name'])
            ->when($r->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByRaw("status = 'new' desc")->orderByDesc('id')->limit(300)->get();
        return response()->json(['data' => $rows, 'new' => ChangeRequest::where('status', 'new')->count()]);
    }

    public function updateRequest(Request $r, ChangeRequest $changeRequest): JsonResponse
    {
        $d = $r->validate([
            'status'     => ['required', Rule::in(['accepted', 'rejected', 'new'])],
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $changeRequest->update($d + ['handled_by' => $r->user()?->id]);
        return response()->json($changeRequest->fresh(['member:id,type,slug,name,certificate_number', 'partner:id,slug,name', 'handler:id,name']));
    }

    /* ------------------------------ отчёты ------------------------------ */

    public function reports(): JsonResponse
    {
        $today = Carbon::today();
        $statusExpr = "CASE WHEN status = 'active' AND expires_at < '{$today->toDateString()}' THEN 'expired' ELSE status END";

        $byStatus = Member::select('type', DB::raw("{$statusExpr} as s"), DB::raw('count(*) as n'))
            ->groupBy('type', DB::raw($statusExpr))->get()
            ->groupBy('type')->map(fn ($rows) => $rows->pluck('n', 's'));

        $active = fn () => Member::currentlyActive();
        $byIndustry = $active()->where('type', 'company')->whereNotNull('industry')
            ->select('industry as code', DB::raw('count(*) as n'))->groupBy('industry')->orderByDesc('n')->get();
        $byRegion = $active()->whereNotNull('region')
            ->select('region as code', 'type', DB::raw('count(*) as n'))->groupBy('region', 'type')->get();

        $expiring = $active()->whereBetween('expires_at', [$today, $today->copy()->addDays(30)])->orderBy('expires_at')
            ->get(['id', 'type', 'name', 'certificate_number', 'expires_at', 'contact_person'])
            ->map(fn ($m) => [
                'id' => $m->id, 'type' => $m->type, 'name' => $m->name, 'certificate_number' => $m->certificate_number,
                'expires_at' => $m->expires_at->toDateString(), 'contact_person' => $m->contact_person,
            ]);
        $docs = PartnerDocument::with('partner:id,name,slug')->where('terminated', false)
            ->whereBetween('valid_until', [$today, $today->copy()->addDays(30)])->orderBy('valid_until')->get()
            ->map(fn ($d) => ['id' => $d->id, 'partner' => $d->partner, 'kind' => $d->kind, 'number' => $d->number, 'valid_until' => $d->valid_until->toDateString()]);

        return response()->json([
            'by_status'   => $byStatus,
            'by_industry' => $byIndustry,
            'by_region'   => $byRegion,
            'expiring_members'   => $expiring,
            'expiring_documents' => $docs,
            'dictionaries' => Dictionary::map(),
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api\Admin\Registry;

use App\Http\Controllers\Controller;
use App\Models\Registry\History;
use App\Models\Registry\Partner;
use App\Services\Registry\Images;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Админка реестра партнёров: карточки, документы, порядок, «Показывать на главной». */
class PartnerController extends Controller
{
    public function index(): JsonResponse
    {
        $list = Partner::with('documents')->orderBy('sort_order')->orderByDesc('id')->get();
        return response()->json(['data' => $list->map(fn (Partner $p) => $this->view($p))]);
    }

    public function show(Partner $partner): JsonResponse
    {
        return response()->json($this->view($partner->load('documents')));
    }

    private function view(Partner $p): array
    {
        return array_merge($p->toArray(), [
            'cooperation_status' => $p->cooperationStatus(),
            'is_public' => $p->isPublic(),
            'documents' => $p->documents->map(fn ($d) => array_merge($d->toArray(), [
                'signed_at' => $d->signed_at?->toDateString(),
                'valid_until' => $d->valid_until?->toDateString(),
                'status' => $d->status(),
                'has_scan' => (bool) $d->scan_path,
                'scan_path' => $d->scan_path,
            ]))->values(),
        ]);
    }

    private function rules(): array
    {
        return [
            'name'          => ['required', 'array'],
            'name.ru'       => ['required', 'string', 'max:255'],
            'name.uz'       => ['nullable', 'string', 'max:255'],
            'name.en'       => ['nullable', 'string', 'max:255'],
            'logo'          => ['required', 'string', 'max:500'],
            'partner_type'  => ['required', 'string', 'max:64'],
            'country'       => ['required', 'string', 'max:64'],
            'about'         => ['nullable', 'array'],
            'about.*'       => ['nullable', 'string', 'max:1000'],
            'website'       => ['nullable', 'url', 'max:255'],
            'is_published'  => ['boolean'],
            'show_on_home'  => ['boolean'],
            'responsible'   => ['nullable', 'array'],
            'responsible.*' => ['nullable', 'string', 'max:255'],
            'notes'         => ['nullable', 'string', 'max:5000'],
            'documents'     => ['required', 'array', 'min:1'],
            'documents.*.id'          => ['nullable', 'integer'],
            'documents.*.kind'        => ['required', 'string', 'max:64'],
            'documents.*.number'      => ['nullable', 'string', 'max:64'],
            'documents.*.signed_at'   => ['required', 'date'],
            'documents.*.valid_until' => ['nullable', 'date'],
            'documents.*.subject'     => ['required', 'array'],
            'documents.*.subject.ru'  => ['required', 'string', 'max:500'],
            'documents.*.subject.uz'  => ['nullable', 'string', 'max:500'],
            'documents.*.subject.en'  => ['nullable', 'string', 'max:500'],
            'documents.*.terminated'  => ['boolean'],
            'documents.*.photo'       => ['nullable', 'string', 'max:500'],
            'documents.*.news_url'    => ['nullable', 'string', 'max:500'],
            'documents.*.scan_path'   => ['nullable', 'string', 'max:255'],
            'documents.*.scan_public' => ['boolean'],
        ];
    }

    private function save(Request $r, ?Partner $p): Partner
    {
        $d = $r->validate($this->rules());
        $docs = $d['documents'];
        unset($d['documents']);

        return DB::transaction(function () use ($d, $docs, $p, $r) {
            $before = $p ? $p->load('documents')->toArray() : null;
            if (! $p) {
                $d['slug'] = Partner::makeSlug($d['name']);
                $d['sort_order'] = (int) Partner::min('sort_order') - 1; // новые — сверху
                $p = Partner::create($d);
            } else {
                $p->update($d);
            }
            $keep = [];
            foreach ($docs as $doc) {
                $doc['scan_public'] = (bool) ($doc['scan_public'] ?? false);
                $doc['terminated'] = (bool) ($doc['terminated'] ?? false);
                $existing = ! empty($doc['id']) ? $p->documents()->whereKey($doc['id'])->first() : null;
                unset($doc['id']);
                if ($existing) {
                    if ($existing->valid_until?->toDateString() !== ($doc['valid_until'] ?? null)) $doc['reminded_at'] = null;
                    $existing->update($doc);
                    $keep[] = $existing->id;
                } else {
                    $keep[] = $p->documents()->create($doc)->id;
                }
            }
            $p->documents()->whereNotIn('id', $keep)->delete();

            $after = $p->fresh('documents')->toArray();
            $before
                ? History::diff('partner', $p->id, $before, $after, $r->user()?->id)
                : History::create(['subject_type' => 'partner', 'subject_id' => $p->id, 'user_id' => $r->user()?->id, 'action' => 'created']);
            return $p;
        });
    }

    public function store(Request $r): JsonResponse
    {
        return response()->json($this->view($this->save($r, null)->load('documents')), 201);
    }

    public function update(Request $r, Partner $partner): JsonResponse
    {
        return response()->json($this->view($this->save($r, $partner)->load('documents')));
    }

    public function destroy(Request $r, Partner $partner): JsonResponse
    {
        History::create(['subject_type' => 'partner', 'subject_id' => $partner->id, 'user_id' => $r->user()?->id, 'action' => 'deleted', 'comment' => $partner->name['ru'] ?? '']);
        $partner->delete();
        return response()->json(['ok' => true]);
    }

    /** Порядок перетаскиванием: ids в нужном порядке. */
    public function reorder(Request $r): JsonResponse
    {
        $ids = $r->validate(['ids' => ['required', 'array'], 'ids.*' => ['integer']])['ids'];
        DB::transaction(function () use ($ids) {
            foreach ($ids as $i => $id) Partner::whereKey($id)->update(['sort_order' => $i + 1]);
        });
        return response()->json(['ok' => true]);
    }

    public function history(Partner $partner): JsonResponse
    {
        $rows = History::with('user:id,name,email')->where('subject_type', 'partner')->where('subject_id', $partner->id)
            ->orderByDesc('id')->limit(200)->get();
        return response()->json(['data' => $rows]);
    }

    public function uploadLogo(Request $r): JsonResponse
    {
        $r->validate(['file' => ['required', 'file', 'max:2048', 'mimes:jpeg,jpg,png,webp,svg']]);
        return response()->json(Images::store($r->file('file'), 'partners'));
    }

    public function uploadScan(Request $r): JsonResponse
    {
        $r->validate(['file' => ['required', 'file', 'max:20480']]);
        return response()->json(['path' => Images::storePrivate($r->file('file'), 'scans')]);
    }

    public function scan(Request $r, int $document)
    {
        $doc = \App\Models\Registry\PartnerDocument::findOrFail($document);
        abort_unless($doc->scan_path && Storage::disk('local')->exists($doc->scan_path), 404);
        return Storage::disk('local')->download($doc->scan_path, "document-{$doc->id}.".pathinfo($doc->scan_path, PATHINFO_EXTENSION));
    }
}

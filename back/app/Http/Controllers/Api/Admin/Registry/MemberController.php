<?php

namespace App\Http\Controllers\Api\Admin\Registry;

use App\Http\Controllers\Controller;
use App\Models\Registry\History;
use App\Models\Registry\Member;
use App\Services\Registry\Images;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Админка реестра: юрлица и физлица. Доступ — роли admin и registry (маршрут). */
class MemberController extends Controller
{
    public function index(Request $r): JsonResponse
    {
        $q = Member::query()->where('type', $r->query('type', 'company'));

        if ($status = $r->query('status')) {
            if ($status === 'expired') {
                $q->where(fn ($w) => $w->where('status', 'expired')
                    ->orWhere(fn ($a) => $a->where('status', 'active')->where('expires_at', '<', Carbon::today())));
            } elseif ($status === 'active') {
                $q->currentlyActive();
            } else {
                $q->where('status', $status);
            }
        }
        if ($days = (int) $r->query('expiring')) {
            $q->currentlyActive()->whereBetween('expires_at', [Carbon::today(), Carbon::today()->addDays($days)]);
        }
        if ($search = trim((string) $r->query('q', ''))) {
            $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';
            $q->where(fn ($w) => $w->whereRaw('CAST(name AS jsonb)::text ILIKE ?', [$like])
                ->orWhere('inn', 'like', $like)->orWhere('certificate_number', 'ilike', $like));
        }
        $sort = $r->query('sort', 'updated');
        match ($sort) {
            'name'    => $q->orderByRaw("lower(name->>'ru')"),
            'expires' => $q->orderByRaw('expires_at asc nulls last'),
            default   => $q->orderByDesc('updated_at'),
        };

        $page = $q->paginate(min(100, max(10, (int) $r->query('per_page', 50))));
        return response()->json([
            'data' => collect($page->items())->map(fn (Member $m) => [
                'id' => $m->id, 'type' => $m->type, 'slug' => $m->slug, 'name' => $m->name, 'image' => $m->image,
                'inn' => $m->inn, 'certificate_number' => $m->certificate_number,
                'status' => $m->status, 'effective_status' => $m->effectiveStatus(),
                'joined_at' => $m->joined_at?->toDateString(), 'expires_at' => $m->expires_at?->toDateString(),
                'region' => $m->region, 'industry' => $m->industry, 'specialization' => $m->specialization,
                'has_consent' => (bool) $m->consent_file, 'is_public' => $m->isPublic(),
                'updated_at' => $m->updated_at?->toIso8601String(),
            ]),
            'meta' => ['total' => $page->total(), 'page' => $page->currentPage(), 'last_page' => $page->lastPage()],
        ]);
    }

    public function show(Member $member): JsonResponse
    {
        return response()->json($this->view($member));
    }

    private function view(Member $m): array
    {
        $data = $m->makeVisible(['pinfl', 'personal_phone'])->toArray();
        unset($data['pinfl_hash']);
        $data['joined_at'] = $m->joined_at?->toDateString();
        $data['expires_at'] = $m->expires_at?->toDateString();
        $data['consent_date'] = $m->consent_date?->toDateString();
        $data['effective_status'] = $m->effectiveStatus();
        $data['is_public'] = $m->isPublic();
        $data['has_consent'] = (bool) $m->consent_file;
        return $data;
    }

    private function rules(string $type, ?Member $m): array
    {
        $rules = [
            'membership_type'  => ['required', 'string', 'max:64'],
            'joined_at'        => ['required', 'date'],
            'expires_at'       => ['required', 'date', 'after_or_equal:joined_at'],
            'council_member'   => ['boolean'],
            'name'             => ['required', 'array'],
            'name.ru'          => ['required', 'string', 'max:255'],
            'name.uz'          => ['nullable', 'string', 'max:255'],
            'name.en'          => ['nullable', 'string', 'max:255'],
            'image'            => ['nullable', 'string', 'max:500'],
            'region'           => ['required', 'string', 'max:64'],
            'description'      => ['nullable', 'array'],
            'description.*'    => ['nullable', 'string', 'max:'.($type === 'company' ? 1000 : 500)],
            'certificates'     => ['nullable', 'array', 'max:30'],
            'certificates.*.code'        => ['nullable', 'string', 'max:64'],
            'certificates.*.name'        => ['required', 'string', 'max:200'],
            'certificates.*.number'      => ['nullable', 'string', 'max:100'],
            'certificates.*.issuer'      => ['nullable', 'string', 'max:200'],
            'certificates.*.year'        => ['nullable', 'integer', 'min:1950', 'max:2100'],
            'certificates.*.valid_until' => ['nullable', 'date'],
            'contacts'          => ['nullable', 'array'],
            'contacts.phone'    => ['nullable', 'string', 'max:50'],
            'contacts.email'    => ['nullable', 'email', 'max:150'],
            'contacts.website'  => ['nullable', 'url', 'max:255'],
            'contacts.telegram' => ['nullable', 'string', 'max:100'],
            'contacts.linkedin' => ['nullable', 'url', 'max:255'],
            'contact_person'       => ['nullable', 'array'],
            'contact_person.name'  => ['nullable', 'string', 'max:200'],
            'contact_person.phone' => ['nullable', 'string', 'max:50'],
            'contact_person.email' => ['nullable', 'email', 'max:150'],
            'fees'             => ['nullable', 'array'],
            'fees.*.date'      => ['required', 'date'],
            'fees.*.amount'    => ['required', 'integer', 'min:0'],
            'fees.*.period'    => ['nullable', 'string', 'max:100'],
            'contract'         => ['nullable', 'string', 'max:255'],
            'notes'            => ['nullable', 'string', 'max:5000'],
            'consent_file'     => ['nullable', 'string', 'max:255'],
            'consent_date'     => ['nullable', 'date'],
        ];

        if ($type === 'company') {
            return $rules + [
                'short_name'        => ['nullable', 'array'],
                'short_name.*'      => ['nullable', 'string', 'max:150'],
                'legal_form'        => ['required', 'string', 'max:64'],
                'inn'               => ['required', 'regex:/^\d{9}$/', Rule::unique('registry_members', 'inn')->where('type', 'company')->ignore($m?->id)],
                'industry'          => ['required', 'string', 'max:64'],
                'industries_extra'  => ['nullable', 'array', 'max:3'],
                'industries_extra.*' => ['string', 'max:64'],
                'okved'             => ['nullable', 'string', 'max:64'],
                'legal_address'     => ['required', 'string', 'max:255'],
                'founded_year'      => ['nullable', 'integer', 'min:1900', 'max:2100'],
                'employees'         => ['nullable', 'string', 'max:16'],
                'head_name'         => ['nullable', 'string', 'max:255'],
                'head_position'     => ['nullable', 'string', 'max:255'],
                'head_public'       => ['boolean'],
                'products'          => ['nullable', 'array', 'max:30'],
                'products.*'        => ['string', 'max:100'],
                'procurement_roles' => ['nullable', 'array'],
                'procurement_roles.*' => [Rule::in(Member::ROLES)],
                'platforms'         => ['nullable', 'array'],
                'platforms.*'       => ['string', 'max:64'],
                'contact_person.name'  => ['required', 'string', 'max:200'],
                'contact_person.phone' => ['required', 'string', 'max:50'],
            ];
        }

        return $rules + [
            'specialization'      => ['required', 'string', 'max:64'],
            'workplace'           => ['nullable', 'string', 'max:255'],
            'position'            => ['nullable', 'string', 'max:255'],
            'workplace_member_id' => ['nullable', 'integer', Rule::exists('registry_members', 'id')->where('type', 'company')],
            'experience_years'    => ['nullable', 'integer', 'min:0', 'max:70'],
            'pinfl'               => [$m ? 'nullable' : 'required', 'regex:/^\d{14}$/'],
            'personal_phone'      => [$m ? 'nullable' : 'required', 'string', 'max:50'],
            'consent_fields'      => ['nullable', 'array'],
            'consent_fields.*'    => [Rule::in(Member::CONSENT_FIELDS)],
            'consent_indexing'    => ['boolean'],
        ];
    }

    private function save(Request $r, ?Member $m): Member
    {
        $type = $m?->type ?? $r->input('type');
        if (! in_array($type, Member::TYPES, true)) throw ValidationException::withMessages(['type' => 'Тип: company или person']);
        $d = validator($r->all(), $this->rules($type, $m))->validate();

        // ПИНФЛ: шифрованное значение + хеш для поиска дублей
        if (! empty($d['pinfl'])) {
            $hash = Member::pinflHash($d['pinfl']);
            if (Member::where('pinfl_hash', $hash)->when($m, fn ($q) => $q->where('id', '!=', $m->id))->exists()) {
                throw ValidationException::withMessages(['pinfl' => 'Физлицо с таким ПИНФЛ уже есть в реестре']);
            }
            $d['pinfl_hash'] = $hash;
        } else {
            unset($d['pinfl'], $d['personal_phone']); // пустое поле в форме = «не менять»
        }
        $d['name'] = array_map(fn ($v) => $v === null ? '' : trim($v), Arr::only($d['name'], ['ru', 'uz', 'en']) + ['uz' => '', 'en' => '']);

        return DB::transaction(function () use ($d, $m, $type, $r) {
            if ($m) {
                $before = $m->toArray();
                $m->fill($d);
                $secret = $m->isDirty('pinfl') || $m->isDirty('personal_phone');
                if ($m->isDirty('name') && $r->boolean('regenerate_slug')) $m->slug = Member::makeSlug($d['name'], $m->id);
                $m->save();
                History::diff('member', $m->id, $before, $m->fresh()->toArray(), $r->user()?->id,
                    comment: $secret ? 'Изменены ПИНФЛ / личный телефон' : null);
                return $m;
            }
            $m = new Member($d);
            $m->type = $type;
            $m->status = 'draft';
            $m->slug = Member::makeSlug($d['name']);
            $m->certificate_number = Member::nextCertificateNumber((int) Carbon::parse($d['joined_at'])->year);
            $m->save();
            History::create(['subject_type' => 'member', 'subject_id' => $m->id, 'user_id' => $r->user()?->id, 'action' => 'created']);
            return $m;
        });
    }

    public function store(Request $r): JsonResponse
    {
        return response()->json($this->view($this->save($r, null)), 201);
    }

    public function update(Request $r, Member $member): JsonResponse
    {
        return response()->json($this->view($this->save($r, $member)));
    }

    /** Смена статуса — всегда с причиной (видна только в админке). */
    public function setStatus(Request $r, Member $member): JsonResponse
    {
        $d = $r->validate([
            'status' => ['required', Rule::in(Member::STATUSES)],
            'reason' => ['required', 'string', 'min:3', 'max:2000'],
            'expires_at' => ['nullable', 'date'],
        ]);
        if ($d['status'] === 'active') {
            if ($member->isCompany() === false && ! $member->consent_file) {
                throw ValidationException::withMessages(['status' => 'Без загруженного согласия карточка физлица не публикуется']);
            }
            $expires = isset($d['expires_at']) ? Carbon::parse($d['expires_at']) : $member->expires_at;
            if (! $expires || $expires->lt(Carbon::today())) {
                throw ValidationException::withMessages(['expires_at' => 'Чтобы сделать членство действующим, продлите срок действия']);
            }
        }
        $old = ['status' => $member->status, 'expires_at' => $member->expires_at?->toDateString()];
        $member->status = $d['status'];
        $member->status_reason = $d['reason'];
        if (! empty($d['expires_at'])) {
            $member->expires_at = $d['expires_at'];
            $member->reminded_30_at = $member->reminded_7_at = null;
        }
        $member->save();
        History::create([
            'subject_type' => 'member', 'subject_id' => $member->id, 'user_id' => $r->user()?->id, 'action' => 'status',
            'changes' => array_filter([
                'status' => [$old['status'], $member->status],
                'expires_at' => $old['expires_at'] !== $member->expires_at?->toDateString() ? [$old['expires_at'], $member->expires_at?->toDateString()] : null,
            ]),
            'comment' => $d['reason'],
        ]);
        return response()->json($this->view($member));
    }

    public function destroy(Request $r, Member $member): JsonResponse
    {
        History::create([
            'subject_type' => 'member', 'subject_id' => $member->id, 'user_id' => $r->user()?->id, 'action' => 'deleted',
            'comment' => ($member->name['ru'] ?? '').' · '.$member->certificate_number,
        ]);
        $member->delete();
        return response()->json(['ok' => true]);
    }

    public function history(Member $member): JsonResponse
    {
        $rows = History::with('user:id,name,email')->where('subject_type', 'member')->where('subject_id', $member->id)
            ->orderByDesc('id')->limit(200)->get();
        return response()->json(['data' => $rows]);
    }

    /** Логотип / фото: предпросмотр и предупреждения возвращаются сразу. */
    public function uploadImage(Request $r): JsonResponse
    {
        $r->validate(['file' => ['required', 'file', 'max:2048', 'mimes:jpeg,jpg,png,webp,svg'], 'kind' => ['nullable', 'in:logo,photo']]);
        $kind = $r->input('kind', 'logo');
        if ($kind === 'photo' && strtolower($r->file('file')->getClientOriginalExtension()) === 'svg') {
            throw ValidationException::withMessages(['file' => 'Фото — JPG или PNG']);
        }
        return response()->json(Images::store($r->file('file'), $kind === 'photo' ? 'photos' : 'logos'));
    }

    /** Файл согласия на публикацию / обработку ПД — в приватное хранилище. */
    public function uploadConsent(Request $r): JsonResponse
    {
        $r->validate(['file' => ['required', 'file', 'max:10240']]);
        return response()->json(['path' => Images::storePrivate($r->file('file'), 'consents')]);
    }

    public function consent(Member $member)
    {
        abort_unless($member->consent_file && Storage::disk('local')->exists($member->consent_file), 404);
        return Storage::disk('local')->download($member->consent_file, 'consent-'.$member->certificate_number.'.'.pathinfo($member->consent_file, PATHINFO_EXTENSION));
    }

    /** Поиск юрлиц-членов для поля «место работы» физлица. */
    public function lookupCompanies(Request $r): JsonResponse
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], trim((string) $r->query('q', ''))).'%';
        $rows = Member::ofType('company')->whereRaw('CAST(name AS jsonb)::text ILIKE ?', [$like])
            ->orderByRaw("lower(name->>'ru')")->limit(20)->get(['id', 'name', 'inn']);
        return response()->json(['data' => $rows]);
    }
}

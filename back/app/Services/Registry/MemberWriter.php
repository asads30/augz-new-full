<?php

namespace App\Services\Registry;

use App\Models\Registry\History;
use App\Models\Registry\Member;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Проверка и сохранение члена реестра — общее для формы в админке и импорта из Excel.
 * Новые записи — черновики с автономером; импорт может передать свой номер и статус.
 */
class MemberWriter
{
    public static function rules(string $type, ?Member $m): array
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
            // только при импорте: перенос существующих номеров и статусов
            'certificate_number' => ['nullable', 'regex:/^DXU-\\d{4}-\\d{4,6}$/', Rule::unique('registry_members', 'certificate_number')->ignore($m?->id)],
            'status'           => ['nullable', Rule::in(Member::STATUSES)],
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

    /**
     * @param array $input   данные формы / строки импорта (type обязателен для новой записи)
     * @param bool  $trusted импорт: разрешены certificate_number и status
     */
    public static function save(array $input, ?Member $m, ?int $userId, bool $regenerateSlug = false, bool $trusted = false, ?string $comment = null): Member
    {
        $type = $m?->type ?? ($input['type'] ?? null);
        if (! in_array($type, Member::TYPES, true)) throw ValidationException::withMessages(['type' => 'Тип: company или person']);
        $d = validator($input, self::rules($type, $m))->validate();
        if (! $trusted) unset($d['certificate_number'], $d['status']);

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
        if (isset($d['name'])) {
            $d['name'] = array_map(fn ($v) => $v === null ? '' : trim($v), Arr::only($d['name'], ['ru', 'uz', 'en']) + ['uz' => '', 'en' => '']);
        }

        return DB::transaction(function () use ($d, $m, $type, $userId, $regenerateSlug, $comment) {
            if ($m) {
                $before = $m->toArray();
                $m->fill(Arr::except($d, ['status']));
                if (isset($d['status']) && $d['status'] !== $m->status) {
                    $m->status = $d['status'];
                    $m->status_reason = $comment;
                }
                $secret = $m->isDirty('pinfl') || $m->isDirty('personal_phone');
                if ($m->isDirty('name') && $regenerateSlug) $m->slug = Member::makeSlug($d['name'], $m->id);
                $m->save();
                $note = trim(implode(' · ', array_filter([$comment, $secret ? 'Изменены ПИНФЛ / личный телефон' : null])));
                History::diff('member', $m->id, $before, $m->fresh()->toArray(), $userId, comment: $note ?: null);
                return $m;
            }
            $m = new Member(Arr::except($d, ['status', 'certificate_number']));
            $m->type = $type;
            $m->status = $d['status'] ?? 'draft';
            if (isset($d['status'])) $m->status_reason = $comment;
            $m->slug = Member::makeSlug($d['name']);
            $m->certificate_number = $d['certificate_number'] ?? Member::nextCertificateNumber((int) Carbon::parse($d['joined_at'])->year);
            $m->save();
            History::create(['subject_type' => 'member', 'subject_id' => $m->id, 'user_id' => $userId, 'action' => 'created', 'comment' => $comment]);
            return $m;
        });
    }
}

<?php

namespace App\Services\Registry;

use App\Models\Registry\Dictionary;
use App\Models\Registry\Member;
use DateTimeInterface;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Импорт членов реестра из Excel (ТЗ, раздел 7).
 * Колонки ищутся по заголовку; значения справочников — кодом или названием на любом языке.
 * Проверка (check) прогоняет все строки в транзакции и откатывает её — так ловятся и дубли внутри файла.
 */
class Importer
{
    const MAX_ROWS = 3000;
    const LIST_SEP = '/\s*[;\n]\s*/u';

    /** [ключ, заголовок, тип, обязательна: true | 'new' — только для новых записей (колонку можно не включать при обновлении)] */
    public static function columns(string $type): array
    {
        $tail = [
            ['membership_type', 'Тип членства', 'dict:membership_type', true],
            ['joined_at', 'Дата вступления', 'date', true],
            ['expires_at', 'Действует до', 'date', true],
            ['status', 'Статус', 'status', false],
            ['council_member', 'Член Совета (да/нет)', 'bool', false],
        ];
        if ($type === 'company') {
            return [
                ['certificate_number', 'Номер свидетельства', 'number', false],
                ['name.ru', 'Полное название (RU)', 'text', true],
                ['name.uz', 'Название (UZ, латиница)', 'text', false],
                ['name.en', 'Название (EN)', 'text', false],
                ['short_name.ru', 'Короткое название', 'text', false],
                ['legal_form', 'Форма (ООО, АО, ЧП…)', 'text', true],
                ['inn', 'ИНН', 'digits', true],
                ['industry', 'Основная отрасль', 'dict:industry', true],
                ['industries_extra', 'Доп. отрасли (через ;)', 'dictlist:industry', false],
                ['okved', 'ОКЭД', 'text', false],
                ['region', 'Регион', 'dict:region', true],
                ['legal_address', 'Юридический адрес', 'text', true],
                ['founded_year', 'Год основания', 'int', false],
                ['employees', 'Сотрудников', 'dict:employees', false],
                ['head_name', 'Руководитель (ФИО)', 'text', false],
                ['head_position', 'Должность руководителя', 'text', false],
                ['head_public', 'Публиковать руководителя (да/нет)', 'bool', false],
                ['description.ru', 'Описание (RU)', 'text', false],
                ['description.uz', 'Описание (UZ)', 'text', false],
                ['description.en', 'Описание (EN)', 'text', false],
                ['products', 'Товары и услуги (через ;)', 'list', false],
                ['procurement_roles', 'Роли в закупках (через ;)', 'dictlist:procurement_role', false],
                ['platforms', 'Площадки (через ;)', 'dictlist:platform', false],
                ['certificates', 'Сертификаты и лицензии (через ;)', 'certs', false],
                ['contacts.phone', 'Телефон', 'phone', false],
                ['contacts.email', 'E-mail', 'text', false],
                ['contacts.website', 'Сайт', 'url', false],
                ['contacts.telegram', 'Telegram', 'text', false],
                ...$tail,
                ['contact_person.name', 'Контактное лицо', 'text', true],
                ['contact_person.phone', 'Телефон контактного лица', 'phone', true],
                ['contact_person.email', 'E-mail контактного лица', 'text', false],
                ['contract', 'Договор (номер, дата)', 'text', false],
                ['notes', 'Заметки', 'text', false],
            ];
        }
        return [
            ['certificate_number', 'Номер свидетельства', 'number', false],
            ['name.ru', 'ФИО (RU)', 'text', true],
            ['name.uz', 'ФИО (UZ, латиница)', 'text', false],
            ['name.en', 'ФИО (EN)', 'text', false],
            ['pinfl', 'ПИНФЛ', 'digits', 'new'],
            ['personal_phone', 'Личный телефон', 'phone', 'new'],
            ['specialization', 'Специализация', 'dict:specialization', true],
            ['region', 'Регион', 'dict:region', true],
            ['workplace', 'Место работы', 'text', false],
            ['position', 'Должность', 'text', false],
            ['experience_years', 'Опыт в закупках, лет', 'int', false],
            ['description.ru', 'О себе (RU)', 'text', false],
            ['description.uz', 'О себе (UZ)', 'text', false],
            ['description.en', 'О себе (EN)', 'text', false],
            ['contacts.email', 'Рабочий e-mail', 'text', false],
            ['contacts.telegram', 'Telegram', 'text', false],
            ['contacts.linkedin', 'LinkedIn', 'url', false],
            ['certificates', 'Сертификаты (через ;)', 'certs', false],
            ...$tail,
            ['consent_fields', 'Согласие: публиковать (фото; место работы; контакты)', 'consent', false],
            ['consent_indexing', 'Согласие на индексацию (да/нет)', 'bool', false],
            ['consent_date', 'Дата согласия', 'date', false],
            ['contract', 'Договор (номер, дата)', 'text', false],
            ['notes', 'Заметки', 'text', false],
        ];
    }

    /* ----------------------------- шаблон ----------------------------- */

    public static function template(string $type): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'reg').'.xlsx';
        $w = new Writer();
        $w->openToFile($tmp);
        $head = (new Style())->setFontBold()->setBackgroundColor('F3E3CF')->setShouldWrapText();
        $cols = self::columns($type);

        $sheet = $w->getCurrentSheet();
        $sheet->setName($type === 'company' ? 'Юрлица' : 'Физлица');
        $sheet->setColumnWidth(26, ...range(1, count($cols)));
        $w->addRow(Row::fromValues(array_map(fn ($c) => $c[1].($c[3] ? ' *' : ''), $cols), $head));

        // справочники: что можно писать в колонках-списках
        $w->addNewSheetAndMakeItCurrent()->setName('Справочники');
        $w->getCurrentSheet()->setColumnWidth(30, 1, 2, 3, 4);
        $w->addRow(Row::fromValues(['Колонка', 'Значение (RU)', 'UZ', 'Код'], $head));
        $map = Dictionary::map();
        foreach ($cols as [, $title, $kind]) {
            if (! str_contains($kind, ':')) continue;
            foreach ($map[explode(':', $kind)[1]] ?? [] as $code => $name) {
                $w->addRow(Row::fromValues([$title, $name['ru'] ?? '', $name['uz'] ?? '', $code]));
            }
        }
        foreach (Member::STATUSES as $s) $w->addRow(Row::fromValues(['Статус', self::STATUS_LABELS[$s], '', $s]));

        $w->addNewSheetAndMakeItCurrent()->setName('Как заполнять');
        $w->getCurrentSheet()->setColumnWidth(110, 1);
        foreach ([
            'Одна строка — один член ассоциации. Колонки со звёздочкой обязательны; порядок колонок любой, ищутся по заголовку.',
            'Даты — в формате ДД.ММ.ГГГГ или ячейкой Excel «Дата».',
            'Отрасль, регион, тип членства и другие списки — как на листе «Справочники» (название или код). Несколько значений — через «;».',
            'Номер свидетельства — если член уже получил номер (DXU-2026-0153). Пусто — номер выдаётся автоматически.',
            'Статус: пусто — «Действующий», если срок не истёк, иначе «Истёк».',
            $type === 'company'
                ? 'Компания с тем же ИНН считается той же: при включённой галочке «Обновлять существующие» её карточка обновится, пустые ячейки ничего не стирают.'
                : 'Физлицо с тем же ПИНФЛ считается тем же. ПИНФЛ и личный телефон хранятся зашифрованными и на сайт не попадают.',
            $type === 'person'
                ? 'Физлицо появится на сайте только после загрузки скана согласия в карточке (в Excel файл не передать).'
                : 'Логотип загружается в карточке после импорта.',
        ] as $line) {
            $w->addRow(Row::fromValues([$line]));
        }
        $w->close();
        return $tmp;
    }

    /* ----------------------------- разбор ----------------------------- */

    const STATUS_LABELS = ['active' => 'Действующий', 'expired' => 'Истёк', 'suspended' => 'Приостановлен', 'excluded' => 'Исключён', 'draft' => 'Черновик'];

    private static function norm(string $s): string
    {
        $s = mb_strtolower(trim(str_replace(['*', 'ё', "\u{00A0}"], ['', 'е', ' '], $s)));
        return preg_replace('/\s+/u', ' ', $s);
    }

    /** @return array{rows: array<int, array{line:int, input:array, errors:array, warnings:array}>, missing: string[]} */
    public static function parse(string $path, string $type): array
    {
        $cols = self::columns($type);
        $byHeader = [];
        foreach ($cols as $c) $byHeader[self::norm($c[1])] = $c;

        $reader = new Reader();
        $reader->open($path);
        $rows = [];
        $index = null;
        $line = 0;
        $missing = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $line++;
                $cells = array_map(fn ($c) => $c->getValue(), $row->getCells());
                if (! array_filter($cells, fn ($v) => $v !== null && $v !== '')) continue;
                if ($index === null) {
                    $index = [];
                    foreach ($cells as $i => $h) {
                        if (is_string($h) && isset($byHeader[self::norm($h)])) $index[$i] = $byHeader[self::norm($h)];
                    }
                    $found = array_map(fn ($c) => $c[0], $index);
                    $missing = array_values(array_map(fn ($c) => $c[1], array_filter($cols, fn ($c) => $c[3] === true && ! in_array($c[0], $found, true))));
                    if (! $index) break 2; // не тот файл
                    continue;
                }
                if (count($rows) >= self::MAX_ROWS) break 2;
                $rows[] = self::mapRow($line, $cells, $index, $type);
            }
            break; // только первый лист
        }
        $reader->close();
        return ['rows' => $rows, 'missing' => $missing, 'recognized' => $index !== null && $index !== []];
    }

    private static function mapRow(int $line, array $cells, array $index, string $type): array
    {
        $input = ['type' => $type];
        $errors = $warnings = $failed = [];
        foreach ($index as $i => [$key, $title, $kind]) {
            $raw = $cells[$i] ?? null;
            if ($raw === null || (is_string($raw) && trim($raw) === '')) continue;
            try {
                $val = self::convert($raw, $kind, $type);
            } catch (\InvalidArgumentException $e) {
                $errors[] = "«{$title}»: ".$e->getMessage();
                $failed[] = explode('.', $key)[0];
                continue;
            }
            if ($val === null || $val === []) continue;
            Arr::set($input, $key, $val);
        }
        if ($type === 'person' && ! empty($input['workplace'])) {
            $wp = self::norm($input['workplace']);
            self::$companies ??= Member::ofType('company')->get(['id', 'name', 'short_name']);
            $company = self::$companies->first(
                fn ($c) => in_array($wp, array_map(fn ($v) => self::norm((string) $v), array_filter([...array_values($c->name ?? []), ...array_values($c->short_name ?? [])])), true)
            );
            if ($company) $input['workplace_member_id'] = $company->id;
        }
        return ['line' => $line, 'input' => $input, 'errors' => $errors, 'warnings' => $warnings, 'failed' => $failed];
    }

    private static array $lookup = [];
    private static ?\Illuminate\Support\Collection $companies = null;

    private static function dictCode(string $kind, string $value): string
    {
        if (! isset(self::$lookup[$kind])) {
            self::$lookup[$kind] = [];
            foreach (Dictionary::map()[$kind] ?? [] as $code => $name) {
                self::$lookup[$kind][self::norm($code)] = $code;
                foreach ((array) $name as $n) if ($n) self::$lookup[$kind][self::norm($n)] = $code;
            }
        }
        $code = self::$lookup[$kind][self::norm($value)] ?? null;
        if ($code === null) throw new \InvalidArgumentException("нет в справочнике значения «{$value}»");
        return $code;
    }

    private static function convert(mixed $raw, string $kind, string $type): mixed
    {
        $str = fn () => trim(is_float($raw) ? sprintf('%.0f', $raw) : (string) $raw);
        [$base, $arg] = array_pad(explode(':', $kind, 2), 2, null);
        return match ($base) {
            'text' => Str::limit($str(), 5000, ''),
            'number' => Member::normalizeNumber($str()) ?? throw new \InvalidArgumentException('номер в формате DXU-2026-0153'),
            'digits' => preg_replace('/\D/', '', $str()),
            'int' => is_numeric($str()) ? (int) $str() : throw new \InvalidArgumentException('нужно число'),
            'phone' => (function () use ($str) {
                $p = $str();
                return preg_match('/^998\d{9}$/', $p) ? '+'.$p : $p;
            })(),
            'url' => preg_match('~^https?://~i', $str()) ? $str() : 'https://'.$str(),
            'bool' => in_array(self::norm($str()), ['да', 'yes', 'ha', '1', 'true', '+', 'x', 'х'], true),
            'date' => self::date($raw),
            'list' => array_values(array_filter(preg_split(self::LIST_SEP, $str()))),
            'dict' => self::dictCode($arg, $str()),
            'dictlist' => array_values(array_unique(array_map(fn ($v) => self::dictCode($arg, $v), array_filter(preg_split(self::LIST_SEP, $str()))))),
            'status' => array_search(self::norm($str()), array_map([self::class, 'norm'], self::STATUS_LABELS), true)
                ?: (in_array($str(), Member::STATUSES, true) ? $str() : throw new \InvalidArgumentException('статус: Действующий, Истёк, Приостановлен, Исключён или Черновик')),
            'consent' => array_values(array_unique(array_map(function ($v) {
                $n = self::norm($v);
                return match (true) {
                    str_starts_with($n, 'фото') || $n === 'photo' => 'photo',
                    str_starts_with($n, 'мест') || $n === 'workplace' => 'workplace',
                    str_starts_with($n, 'контакт') || $n === 'contacts' => 'contacts',
                    default => throw new \InvalidArgumentException("неизвестное поле согласия «{$v}»"),
                };
            }, array_filter(preg_split(self::LIST_SEP, $str()))))),
            'certs' => array_map(function ($v) use ($type) {
                if ($type === 'person') {
                    try {
                        $code = self::dictCode('person_certificate', $v);
                        return ['code' => $code, 'name' => Dictionary::label('person_certificate', $code)['ru'] ?? $v];
                    } catch (\InvalidArgumentException) {
                    }
                }
                return ['name' => Str::limit($v, 200, '')];
            }, array_values(array_filter(preg_split(self::LIST_SEP, $str())))),
            default => $str(),
        };
    }

    private static function date(mixed $raw): string
    {
        if ($raw instanceof DateTimeInterface) return $raw->format('Y-m-d');
        if (is_int($raw) || is_float($raw)) { // серийный номер даты Excel
            return Carbon::create(1899, 12, 30)->addDays((int) $raw)->toDateString();
        }
        $s = trim((string) $raw);
        foreach (['d.m.Y', 'd/m/Y', 'Y-m-d', 'd.m.y', 'd-m-Y'] as $f) {
            $d = \DateTime::createFromFormat('!'.$f, $s);
            if ($d && $d->format($f) === $s) return $d->format('Y-m-d');
        }
        throw new \InvalidArgumentException("«{$s}» — нет такой даты или формат не ДД.ММ.ГГГГ");
    }

    /* ----------------------------- загрузка ----------------------------- */

    /**
     * Проверка (dryRun) или загрузка. Строки с ошибками пропускаются, остальные сохраняются.
     * @return array{summary: array, rows: array}
     */
    public static function run(array $parsed, string $type, bool $dryRun, bool $updateExisting, ?int $userId): array
    {
        $today = Carbon::today();
        $out = [];
        $seen = []; // id записи → строка файла, которая её создала/обновила
        $sum = ['total' => count($parsed), 'create' => 0, 'update' => 0, 'skip' => 0, 'error' => 0];

        DB::beginTransaction();
        try {
            foreach ($parsed as $r) {
                $in = $r['input'];
                $res = ['line' => $r['line'], 'name' => $in['name']['ru'] ?? '—', 'errors' => $r['errors'], 'warnings' => $r['warnings'], 'action' => null];
                if (! isset($in['status']) && isset($in['expires_at'])) {
                    $in['status'] = Carbon::parse($in['expires_at'])->lt($today) ? 'expired' : 'active';
                }

                // ошибки формата: заодно показать и остальные ошибки строки
                if ($res['errors']) {
                    $v = validator($in, MemberWriter::rules($type, null));
                    foreach ($v->errors()->messages() as $field => $msgs) {
                        if (! in_array(explode('.', $field)[0], $r['failed'] ?? [], true)) array_push($res['errors'], ...$msgs);
                    }
                }
                $existing = self::findExisting($type, $in);
                if (! $res['errors'] && $existing && isset($seen[$existing->id])) {
                    $res['errors'][] = "Повторяет строку {$seen[$existing->id]} этого файла (тот же ".($type === 'company' ? 'ИНН' : 'ПИНФЛ').' или номер)';
                    $existing = null;
                }
                if (! $res['errors'] && $existing && ! $updateExisting) {
                    $res['action'] = 'skip';
                    $res['warnings'][] = "Уже в реестре: {$existing->certificate_number}";
                    $res['certificate_number'] = $existing->certificate_number;
                    $res['id'] = $existing->id;
                }
                if (! $res['errors'] && $res['action'] === null) {
                    try {
                        $m = DB::transaction(fn () => MemberWriter::save(
                            $existing ? self::mergeInto($existing, $in) : $in,
                            $existing, $userId, trusted: true, comment: 'Импорт из Excel',
                        ));
                        $res['action'] = $existing ? 'update' : 'create';
                        $res['id'] = $m->id;
                        $seen[$m->id] = $r['line'];
                        $res['certificate_number'] = $m->certificate_number;
                        if ($type === 'person' && ! $m->consent_file) $res['warnings'][] = 'Нет файла согласия — на сайте появится после его загрузки';
                        if ($type === 'company' && ! $m->image) $res['warnings'][] = 'Без логотипа — на сайте будут инициалы';
                    } catch (ValidationException $e) {
                        $res['errors'] = array_merge($res['errors'], array_values(Arr::flatten($e->errors())));
                    }
                }
                if ($res['errors']) $res['action'] = 'error';
                $sum[$res['action']]++;
                $out[] = $res;
            }
            $dryRun ? DB::rollBack() : DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        if ($dryRun) foreach ($out as &$o) unset($o['id']);
        return ['summary' => $sum, 'rows' => $out];
    }

    private static function findExisting(string $type, array $in): ?Member
    {
        if (! empty($in['certificate_number'])) {
            $m = Member::where('certificate_number', $in['certificate_number'])->first();
            if ($m) return $m->type === $type ? $m : null;
        }
        if ($type === 'company' && ! empty($in['inn'])) return Member::ofType('company')->where('inn', $in['inn'])->first();
        if ($type === 'person' && ! empty($in['pinfl'])) return Member::where('pinfl_hash', Member::pinflHash($in['pinfl']))->first();
        return null;
    }

    /** Обновление: пустые ячейки не стирают данные карточки. */
    private static function mergeInto(Member $m, array $in): array
    {
        $base = Arr::except($m->toArray(), ['id', 'slug', 'created_at', 'updated_at', 'status_reason', 'reminded_30_at', 'reminded_7_at', 'effective_status']);
        foreach (['joined_at', 'expires_at', 'consent_date'] as $d) $base[$d] = $m->{$d}?->toDateString();
        foreach ($in as $k => $v) {
            $base[$k] = is_array($v) && ! array_is_list($v) && is_array($base[$k] ?? null) ? array_merge($base[$k], $v) : $v;
        }
        return array_filter($base, fn ($v) => $v !== null);
    }
}

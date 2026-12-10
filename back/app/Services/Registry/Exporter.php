<?php

namespace App\Services\Registry;

use App\Models\Registry\Dictionary;
use App\Models\Registry\Member;
use App\Models\Registry\PartnerDocument;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Выгрузка реестра в Excel — в колонках шаблона импорта (файл можно поправить и загрузить обратно).
 * ПИНФЛ и личный телефон не выгружаются: строки физлиц сопоставляются по номеру свидетельства.
 */
class Exporter
{
    const PRIVATE = ['pinfl', 'personal_phone'];

    private static function head(): Style
    {
        return (new Style())->setFontBold()->setBackgroundColor('F3E3CF')->setShouldWrapText();
    }

    public static function members(string $type, ?string $status = null): string
    {
        $cols = array_values(array_filter(Importer::columns($type), fn ($c) => ! in_array($c[0], self::PRIVATE, true)));
        $tmp = tempnam(sys_get_temp_dir(), 'reg').'.xlsx';
        $w = new Writer();
        $w->openToFile($tmp);
        $sheet = $w->getCurrentSheet();
        $sheet->setName($type === 'company' ? 'Юрлица' : 'Физлица');
        $sheet->setColumnWidth(24, ...range(1, count($cols) + 3));
        $w->addRow(Row::fromValues([...array_map(fn ($c) => $c[1], $cols), 'Статус на сегодня', 'Причина статуса', 'Адрес карточки'], self::head()));

        $q = Member::ofType($type)->orderByRaw("lower(name->>'ru')");
        if ($status === 'active') $q->currentlyActive();
        elseif ($status) $q->where('status', $status);
        $site = rtrim((string) config('registry.site_url'), '/');
        $q->chunk(500, function ($rows) use ($w, $cols, $type, $site) {
            foreach ($rows as $m) {
                $data = $m->toArray();
                $vals = array_map(fn ($c) => self::cell(Arr::get($data, $c[0]), $c[2]), $cols);
                $public = $m->isPublic() ? $site.'/members/'.($type === 'company' ? 'companies' : 'people').'/'.$m->slug : '';
                $w->addRow(Row::fromValues([...$vals, Importer::STATUS_LABELS[$m->effectiveStatus()] ?? $m->effectiveStatus(), $m->status_reason, $public]));
            }
        });
        $w->close();
        return $tmp;
    }

    private static function cell(mixed $v, string $kind): mixed
    {
        if ($v === null || $v === '' || $v === []) return null;
        [$base, $arg] = array_pad(explode(':', $kind, 2), 2, null);
        $label = fn ($code) => Dictionary::label($arg, $code)['ru'] ?? $code;
        return match ($base) {
            'date' => Carbon::parse($v)->format('d.m.Y'),
            'bool' => $v ? 'да' : 'нет',
            'dict' => $label($v),
            'dictlist' => implode('; ', array_map($label, (array) $v)),
            'list' => implode('; ', (array) $v),
            'status' => Importer::STATUS_LABELS[$v] ?? $v,
            'consent' => implode('; ', array_map(fn ($f) => ['photo' => 'фото', 'workplace' => 'место работы', 'contacts' => 'контакты'][$f] ?? $f, (array) $v)),
            'certs' => implode('; ', array_map(fn ($c) => $c['name'] ?? '', (array) $v)),
            default => is_array($v) ? json_encode($v, JSON_UNESCAPED_UNICODE) : $v,
        };
    }

    /** Отчёты: статусы, отрасли, регионы, истекающие членства и документы. */
    public static function reports(): string
    {
        $today = Carbon::today();
        $tmp = tempnam(sys_get_temp_dir(), 'rep').'.xlsx';
        $w = new Writer();
        $w->openToFile($tmp);
        $dict = Dictionary::map();
        $lbl = fn ($kind, $code) => $dict[$kind][$code]['ru'] ?? $code;

        $w->getCurrentSheet()->setName('Статусы')->setColumnWidth(22, 1, 2, 3);
        $w->addRow(Row::fromValues(['Статус', 'Юрлица', 'Физлица'], self::head()));
        $expr = "CASE WHEN status = 'active' AND expires_at < '{$today->toDateString()}' THEN 'expired' ELSE status END";
        $counts = Member::select('type', DB::raw("{$expr} as s"), DB::raw('count(*) as n'))->groupBy('type', DB::raw($expr))->get();
        foreach (Member::STATUSES as $s) {
            $n = fn ($t) => (int) ($counts->first(fn ($r) => $r->type === $t && $r->s === $s)?->n ?? 0);
            $w->addRow(Row::fromValues([Importer::STATUS_LABELS[$s], $n('company'), $n('person')]));
        }

        $w->addNewSheetAndMakeItCurrent()->setName('Отрасли')->setColumnWidth(40, 1);
        $w->addRow(Row::fromValues(['Отрасль (действующие юрлица)', 'Количество'], self::head()));
        foreach (Member::currentlyActive()->where('type', 'company')->whereNotNull('industry')->select('industry', DB::raw('count(*) as n'))->groupBy('industry')->orderByDesc('n')->get() as $r) {
            $w->addRow(Row::fromValues([$lbl('industry', $r->industry), (int) $r->n]));
        }

        $w->addNewSheetAndMakeItCurrent()->setName('Регионы')->setColumnWidth(36, 1);
        $w->addRow(Row::fromValues(['Регион (действующие)', 'Юрлица', 'Физлица', 'Всего'], self::head()));
        $reg = Member::currentlyActive()->whereNotNull('region')->select('region', 'type', DB::raw('count(*) as n'))->groupBy('region', 'type')->get()->groupBy('region');
        foreach ($reg->sortByDesc(fn ($g) => $g->sum('n')) as $code => $g) {
            $c = (int) ($g->firstWhere('type', 'company')->n ?? 0);
            $p = (int) ($g->firstWhere('type', 'person')->n ?? 0);
            $w->addRow(Row::fromValues([$lbl('region', $code), $c, $p, $c + $p]));
        }

        $w->addNewSheetAndMakeItCurrent()->setName('Истекают 30 дней')->setColumnWidth(30, 1, 2, 3, 4, 5, 6);
        $w->addRow(Row::fromValues(['Член', 'Тип', 'Свидетельство', 'Действует до', 'Контактное лицо', 'Телефон / e-mail'], self::head()));
        foreach (Member::currentlyActive()->whereBetween('expires_at', [$today, $today->copy()->addDays(30)])->orderBy('expires_at')->get() as $m) {
            $cp = $m->contact_person ?? [];
            $w->addRow(Row::fromValues([$m->name['ru'] ?? '', $m->type === 'company' ? 'юрлицо' : 'физлицо', $m->certificate_number,
                $m->expires_at->format('d.m.Y'), $cp['name'] ?? '', implode(', ', array_filter([$cp['phone'] ?? null, $cp['email'] ?? null]))]));
        }
        $docs = PartnerDocument::with('partner:id,name')->where('terminated', false)->whereBetween('valid_until', [$today, $today->copy()->addDays(30)])->orderBy('valid_until')->get();
        if ($docs->isNotEmpty()) {
            $w->addNewSheetAndMakeItCurrent()->setName('Документы партнёров')->setColumnWidth(30, 1, 2, 3, 4);
            $w->addRow(Row::fromValues(['Партнёр', 'Документ', 'Номер', 'Действует до'], self::head()));
            foreach ($docs as $d) {
                $w->addRow(Row::fromValues([$d->partner?->name['ru'] ?? '', $lbl('document_kind', $d->kind), $d->number, $d->valid_until->format('d.m.Y')]));
            }
        }
        $w->close();
        return $tmp;
    }
}

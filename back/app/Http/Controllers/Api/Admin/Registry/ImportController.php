<?php

namespace App\Http\Controllers\Api\Admin\Registry;

use App\Http\Controllers\Controller;
use App\Models\Registry\Member;
use App\Services\Registry\Exporter;
use App\Services\Registry\Importer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Excel: импорт членов (шаблон, проверка, загрузка) и выгрузки реестра и отчётов. */
class ImportController extends Controller
{
    public function template(Request $r)
    {
        $type = $r->validate(['type' => ['required', Rule::in(Member::TYPES)]])['type'];
        $file = Importer::template($type);
        return response()->download($file, $type === 'company' ? 'reestr-yurlica-shablon.xlsx' : 'reestr-fizlica-shablon.xlsx')->deleteFileAfterSend();
    }

    public function import(Request $r): JsonResponse
    {
        $d = $r->validate([
            'type' => ['required', Rule::in(Member::TYPES)],
            'file' => ['required', 'file', 'max:5120', 'mimes:xlsx'],
            'mode' => ['required', Rule::in(['check', 'run'])],
            'update_existing' => ['nullable', 'in:0,1,true,false'],
        ]);
        @set_time_limit(300);
        $parsed = Importer::parse($r->file('file')->getRealPath(), $d['type']);
        if (! $parsed['recognized']) {
            throw ValidationException::withMessages(['file' => 'Не найдены колонки реестра. Скачайте шаблон и заполните его.']);
        }
        if ($parsed['missing']) {
            throw ValidationException::withMessages(['file' => 'Нет обязательных колонок: '.implode(', ', $parsed['missing'])]);
        }
        if (! $parsed['rows']) {
            throw ValidationException::withMessages(['file' => 'В файле нет строк с данными']);
        }
        $res = Importer::run($parsed['rows'], $d['type'], $d['mode'] === 'check', $r->boolean('update_existing'), $r->user()?->id);
        return response()->json($res + ['mode' => $d['mode'], 'limit' => Importer::MAX_ROWS]);
    }

    public function export(Request $r)
    {
        $d = $r->validate(['type' => ['required', Rule::in(Member::TYPES)], 'status' => ['nullable', Rule::in(Member::STATUSES)]]);
        $file = Exporter::members($d['type'], $d['status'] ?? null);
        $name = ($d['type'] === 'company' ? 'reestr-yurlica' : 'reestr-fizlica').'-'.now()->format('Y-m-d').'.xlsx';
        return response()->download($file, $name)->deleteFileAfterSend();
    }

    public function reports()
    {
        return response()->download(Exporter::reports(), 'reestr-otchety-'.now()->format('Y-m-d').'.xlsx')->deleteFileAfterSend();
    }
}

<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Api\EventController as PublicEvents;
use App\Http\Controllers\Controller;
use App\Http\Requests\SaveEventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\Shop\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        $q = PublicEvents::withTaken(Event::query())
            ->withCount(['registrations as registrations_new' => fn ($r) => $r->where('status', 'new')])
            ->orderByDesc('starts_at');
        return EventResource::collection($q->get());
    }

    public function show(Event $event): EventResource
    {
        return new EventResource(PublicEvents::withTaken(Event::whereKey($event->id))->first());
    }

    public function store(SaveEventRequest $request): EventResource
    {
        $data = $this->prepare($request->validated());
        return new EventResource(Event::create($data));
    }

    public function update(SaveEventRequest $request, Event $event): EventResource
    {
        $event->update($this->prepare($request->validated(), $event));
        return new EventResource($event->fresh());
    }

    public function destroy(Event $event): JsonResponse
    {
        $event->delete();
        return response()->json(null, 204);
    }

    /** Адрес из названия, если не задан: «Вебинар по закупкам» → vebinar-po-zakupkam(-2). */
    private function prepare(array $d, ?Event $event = null): array
    {
        $slug = $d['slug'] ?? null;
        if (! $slug) {
            $base = Str::slug($d['title']['ru'] ?? '', '-', 'ru') ?: Str::slug($d['title']['en'] ?? '') ?: 'event';
            $base = Str::limit($base, 100, '');
            $slug = $base;
            for ($i = 2; Event::where('slug', $slug)->when($event, fn ($q) => $q->whereKeyNot($event->id))->exists(); $i++) {
                $slug = "{$base}-{$i}";
            }
        }
        $d['slug'] = $slug;
        // Eloquent сохраняет дату в её собственном поясе: «15:00+05:00» легло бы как 15:00 UTC — приводим к UTC
        foreach (['starts_at', 'ends_at', 'registration_deadline'] as $k) {
            if (! empty($d[$k])) $d[$k] = Carbon::parse($d[$k], Event::TZ)->utc();
        }
        $d['price'] = ($d['price'] ?? null) ?: null;
        $d['speakers'] = array_values(array_filter($d['speakers'] ?? [], fn ($s) => trim($s['name'] ?? '') !== ''));
        return $d;
    }

    public function registrations(Event $event): JsonResponse
    {
        return response()->json([
            'event' => new EventResource(PublicEvents::withTaken(Event::whereKey($event->id))->first()),
            'data'  => $event->registrations()->latest()->get()->map(fn ($r) => [
                'id' => $r->id, 'name' => $r->name, 'phone' => Phone::format($r->phone), 'email' => $r->email,
                'organization' => $r->organization, 'locale' => $r->locale, 'status' => $r->status,
                'created_at' => $r->created_at->toIso8601String(),
            ]),
        ]);
    }

    public function updateRegistration(Request $request, EventRegistration $registration): JsonResponse
    {
        $d = $request->validate(['status' => ['required', 'in:'.implode(',', EventRegistration::STATUSES)]]);
        $registration->update($d);
        return response()->json(['ok' => true]);
    }

    public function destroyRegistration(EventRegistration $registration): JsonResponse
    {
        $registration->delete();
        return response()->json(null, 204);
    }

    /** CSV для Excel: UTF-8 с BOM, разделитель «;». */
    public function export(Event $event): StreamedResponse
    {
        $status = ['new' => 'Новая', 'confirmed' => 'Подтверждена', 'attended' => 'Пришёл', 'cancelled' => 'Отменена'];
        $name = 'registrations-'.$event->slug.'.csv';
        return response()->streamDownload(function () use ($event, $status) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            // текст из формы не должен стать формулой в Excel (=, +, -, @ в начале)
            $safe = fn ($v) => preg_match('/^[=+\-@\t\r]/', (string) $v) ? "'".$v : $v;
            fputcsv($out, ['Дата записи', 'Имя', 'Телефон', 'Email', 'Организация', 'Язык', 'Статус'], ';');
            foreach ($event->registrations()->oldest()->cursor() as $r) {
                fputcsv($out, [
                    $r->created_at->setTimezone(Event::TZ)->format('d.m.Y H:i'), $safe($r->name), ltrim(Phone::format($r->phone), '+'),
                    $safe($r->email), $safe($r->organization), $r->locale, $status[$r->status] ?? $r->status,
                ], ';');
            }
            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=utf-8']);
    }
}

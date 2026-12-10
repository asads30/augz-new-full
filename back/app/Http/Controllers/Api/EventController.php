<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\Events\EventNotify;
use App\Services\Shop\Phone;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class EventController extends Controller
{
    public static function withTaken($q)
    {
        return $q->withCount(['registrations as registrations_taken' => fn ($r) => $r->where('status', '!=', 'cancelled')]);
    }

    /** ?scope=upcoming (по возрастанию даты) | past (сначала свежие) | all; ?limit= */
    public function index(Request $request): AnonymousResourceCollection
    {
        $scope = $request->query('scope', 'all');
        $limit = min(100, max(1, (int) $request->query('limit', 100)));
        $now = now();
        $q = self::withTaken(Event::active());

        // прошедшее = закончилось (ends_at, а без него — начало + 2 часа)
        $endExpr = "COALESCE(ends_at, starts_at + interval '2 hours')";
        if ($scope === 'upcoming') $q->whereRaw("{$endExpr} >= ?", [$now])->orderBy('starts_at');
        elseif ($scope === 'past') $q->whereRaw("{$endExpr} < ?", [$now])->orderByDesc('starts_at');
        else $q->orderByDesc('starts_at');

        return EventResource::collection($q->limit($limit)->get());
    }

    public function show(string $slug): EventResource
    {
        $event = self::withTaken(Event::active())->where('slug', $slug)->firstOrFail();
        return new EventResource($event);
    }

    public function register(Request $request, string $slug): JsonResponse
    {
        $event = Event::active()->where('slug', $slug)->firstOrFail();
        $d = $request->validate([
            'name'         => ['required', 'string', 'min:2', 'max:120'],
            'phone'        => ['required', 'string', 'max:32'],
            'email'        => ['nullable', 'email', 'max:190'],
            'organization' => ['nullable', 'string', 'max:190'],
            'locale'       => ['nullable', 'in:ru,uz,en'],
            'consent'      => ['accepted'],
            'website'      => ['nullable', 'string'], // ловушка для ботов: люди это поле не видят
        ]);
        if (! empty($d['website'])) return response()->json(['ok' => true, 'already' => false, 'online_url' => null]);
        $phone = Phone::normalize($d['phone']);
        if (! $phone) return response()->json(['code' => 'phone', 'message' => 'Invalid phone'], 422);

        $link = $event->format !== 'offline' ? $event->online_url : null;

        // повторная запись с тем же телефоном — не ошибка
        if ($event->registrations()->where('phone', $phone)->where('status', '!=', 'cancelled')->exists()) {
            return response()->json(['ok' => true, 'already' => true, 'online_url' => $link]);
        }

        $result = DB::transaction(function () use ($event, $d, $phone) {
            $locked = Event::whereKey($event->id)->lockForUpdate()->first();
            if ($block = $locked->registrationBlock()) return $block;
            return EventRegistration::updateOrCreate(
                ['event_id' => $event->id, 'phone' => $phone], // была отменена — запись возвращается
                [
                    'name'         => trim($d['name']),
                    'email'        => $d['email'] ?? null,
                    'organization' => isset($d['organization']) ? trim($d['organization']) : null,
                    'locale'       => $d['locale'] ?? 'ru',
                    'status'       => 'new',
                    'consent_at'   => now(),
                ],
            );
        });

        if (is_string($result)) {
            return response()->json(['code' => $result, 'message' => 'Registration is not available'], 422);
        }

        EventNotify::registered($event, $result);

        return response()->json(['ok' => true, 'already' => false, 'online_url' => $link]);
    }

    /** Файл .ics «Добавить в календарь». */
    public function ics(Request $request, string $slug)
    {
        $event = Event::active()->where('slug', $slug)->firstOrFail();
        $loc = in_array($request->query('lang'), ['uz', 'en'], true) ? $request->query('lang') : 'ru';
        return response(EventNotify::ics($event, $loc), 200, [
            'Content-Type'        => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$event->slug.'.ics"',
        ]);
    }
}

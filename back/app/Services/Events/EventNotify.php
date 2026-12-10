<?php

namespace App\Services\Events;

use App\Mail\EventRegistered;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\Registry\Notifier;
use App\Services\Shop\Phone;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/** Новая запись: карточка в Telegram-группу менеджеров и письмо участнику (если указал email). Ошибки не мешают записи. */
class EventNotify
{
    public static function registered(Event $event, EventRegistration $r): void
    {
        try {
            $e = fn ($s) => Notifier::esc($s);
            $taken = $event->takenSeats();
            $admin = rtrim((string) config('shop.admin_url'), '/')."/events/{$event->id}";
            $lines = [
                '🎟 <b>Запись на мероприятие</b>',
                '<b>'.$e($event->t('title')).'</b>',
                '🗓 '.self::when($event, 'ru'),
                '',
                '👤 '.$e($r->name),
                '📞 '.$e(Phone::format($r->phone)),
                $r->email ? '✉️ '.$e($r->email) : null,
                $r->organization ? '🏢 '.$e($r->organization) : null,
                '🌐 '.strtoupper($r->locale),
                '',
                'Записей: '.$taken.($event->capacity ? " из {$event->capacity}" : ''),
                '<a href="'.$e($admin).'">Открыть в админке</a>',
            ];
            Notifier::send(implode("\n", array_filter($lines, fn ($l) => $l !== null)));
        } catch (\Throwable $ex) {
            Log::warning('events: Telegram', ['error' => $ex->getMessage()]);
        }

        if ($r->email) {
            try {
                Mail::to($r->email)->send(new EventRegistered($event, $r));
            } catch (\Throwable $ex) {
                Log::warning('events: письмо не отправлено', ['error' => $ex->getMessage()]);
            }
        }
    }

    /** «12 декабря 2026, 15:00–17:00 (Ташкент)» на нужном языке. */
    public static function when(Event $event, string $loc): string
    {
        $s = $event->starts_at->copy()->setTimezone(Event::TZ)->locale($loc === 'uz' ? 'uz_Latn' : $loc);
        $end = $event->ends_at?->copy()->setTimezone(Event::TZ);
        $date = $loc === 'en' ? $s->isoFormat('MMMM D, YYYY') : $s->isoFormat('D MMMM YYYY');
        if ($loc === 'uz') $date = $s->day.'-'.mb_strtolower($s->isoFormat('MMMM')).', '.$s->year; // «15-dekabr, 2026»
        $time = $s->format('H:i').($end && $end->isSameDay($s) ? '–'.$end->format('H:i') : '');
        $tz = ['ru' => 'по Ташкенту', 'uz' => 'Toshkent vaqti', 'en' => 'Tashkent time'][$loc] ?? 'по Ташкенту';
        return "{$date}, {$time} ({$tz})";
    }

    /** Файл .ics для календаря (Google, Outlook, iPhone). Ссылка на трансляцию — только в письме записавшемуся. */
    public static function ics(Event $event, string $loc = 'ru', bool $withLink = false): string
    {
        $fmt = fn ($d) => $d->copy()->utc()->format('Ymd\THis\Z');
        $esc = fn ($s) => str_replace(["\\", ';', ',', "\r\n", "\n"], ["\\\\", '\;', '\,', '\n', '\n'], (string) $s);
        $url = rtrim((string) config('app.frontend_url'), '/').($loc === 'ru' ? '' : "/{$loc}")."/events/{$event->slug}";
        $place = $event->format === 'offline' ? $event->t('location', $loc) : (($withLink ? $event->online_url : null) ?: $url);
        $lines = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//dxu.uz//events//RU', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:event-'.$event->id.'@dxu.uz',
            'DTSTAMP:'.$fmt(now()),
            'DTSTART:'.$fmt($event->starts_at),
            'DTEND:'.$fmt($event->endsAt()),
            'SUMMARY:'.$esc($event->t('title', $loc)),
            'DESCRIPTION:'.$esc(trim($event->t('summary', $loc)."\n".$url)),
            'LOCATION:'.$esc($place),
            'URL:'.$url,
            'END:VEVENT', 'END:VCALENDAR',
        ];
        return implode("\r\n", $lines)."\r\n";
    }
}

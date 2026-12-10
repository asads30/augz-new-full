<?php

namespace App\Mail;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Services\Events\EventNotify;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** Подтверждение записи на языке участника + файл .ics для календаря. */
class EventRegistered extends Mailable
{
    use Queueable, SerializesModels;

    public const TEXT = [
        'ru' => ['subject' => 'Вы записаны: ', 'hello' => 'Здравствуйте', 'intro' => 'Вы записаны на мероприятие Ассоциации участников государственных закупок Узбекистана.', 'when' => 'Когда', 'where' => 'Где', 'online' => 'Онлайн', 'link' => 'Ссылка на трансляцию', 'calendar' => 'Во вложении — файл для календаря.', 'details' => 'Подробнее о мероприятии', 'footer' => 'Вы получили письмо, потому что записались на сайте dxu.uz. Если это были не вы — просто проигнорируйте его.'],
        'uz' => ['subject' => "Siz ro'yxatdan o'tdingiz: ", 'hello' => 'Assalomu alaykum', 'intro' => "Siz O'zbekiston davlat xaridlari ishtirokchilari uyushmasi tadbiriga ro'yxatdan o'tdingiz.", 'when' => 'Qachon', 'where' => 'Qayerda', 'online' => 'Onlayn', 'link' => 'Translyatsiya havolasi', 'calendar' => "Ilovada — taqvim uchun fayl.", 'details' => 'Tadbir haqida batafsil', 'footer' => "Siz dxu.uz saytida ro'yxatdan o'tganingiz uchun bu xatni oldingiz. Agar bu siz bo'lmasangiz, e'tibor bermang."],
        'en' => ['subject' => 'You are registered: ', 'hello' => 'Hello', 'intro' => 'You are registered for an event of the Association of Public Procurement Participants of Uzbekistan.', 'when' => 'When', 'where' => 'Where', 'online' => 'Online', 'link' => 'Live stream link', 'calendar' => 'A calendar file is attached.', 'details' => 'Event details', 'footer' => 'You received this email because you registered on dxu.uz. If it was not you, just ignore it.'],
    ];

    public function __construct(public Event $event, public EventRegistration $reg) {}

    private function loc(): string
    {
        return array_key_exists($this->reg->locale, self::TEXT) ? $this->reg->locale : 'ru';
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            from: new Address('complaints@dxu.uz', 'АУГЗ / DXIU'),
            subject: self::TEXT[$this->loc()]['subject'].$this->event->t('title', $this->loc()),
        );
    }

    public function content(): Content
    {
        $loc = $this->loc();
        $base = rtrim((string) config('app.frontend_url'), '/');
        return new Content(view: 'emails.event-registered', with: [
            'tx'    => self::TEXT[$loc],
            'loc'   => $loc,
            'title' => $this->event->t('title', $loc),
            'when'  => EventNotify::when($this->event, $loc),
            'where' => $this->event->format === 'online' ? self::TEXT[$loc]['online'] : trim($this->event->t('location', $loc).($this->event->format === 'hybrid' ? ' · '.self::TEXT[$loc]['online'] : '')),
            'link'  => $this->event->format !== 'offline' ? $this->event->online_url : null,
            'url'   => $base.($loc === 'ru' ? '' : "/{$loc}")."/events/{$this->event->slug}",
        ]);
    }

    public function attachments(): array
    {
        return [Attachment::fromData(fn () => EventNotify::ics($this->event, $this->loc(), true), 'event.ics')->withMime('text/calendar')];
    }
}

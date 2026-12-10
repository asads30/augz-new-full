<?php

namespace App\Services\Registry;

use App\Models\Registry\Member;
use App\Models\Registry\PartnerDocument;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/**
 * Ежедневно (schedule registry-daily):
 *  - «Действующий» с прошедшим сроком → «Истёк»;
 *  - за 30 и 7 дней до окончания членства — Telegram администратору и письмо контактному лицу;
 *  - за 30 дней до окончания документа с партнёром — Telegram администратору.
 */
class Reminders
{
    public static function run(): array
    {
        $expired = Member::expireOverdue();
        $today = Carbon::today();
        $admin = rtrim(config('registry.admin_url'), '/');
        $sent = 0;

        foreach ([30 => 'reminded_30_at', 7 => 'reminded_7_at'] as $days => $col) {
            $members = Member::currentlyActive()->whereNull($col)
                ->whereBetween('expires_at', [$today, $today->copy()->addDays($days)])->get();
            foreach ($members as $m) {
                $left = $today->diffInDays($m->expires_at);
                Notifier::send(implode("\n", [
                    "⏳ <b>Членство заканчивается через {$left} дн.</b>",
                    Notifier::esc($m->name['ru'] ?? '').' · '.Notifier::esc($m->certificate_number),
                    'Срок: '.$m->expires_at->format('d.m.Y'),
                    "{$admin}/registry/".($m->isCompany() ? 'companies' : 'people')."?id={$m->id}",
                ]));
                $email = $m->contact_person['email'] ?? null;
                if ($email && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        Mail::raw(self::letter($m, $left), function ($msg) use ($email, $m) {
                            $msg->to($email)->subject('Членство в ассоциации DXU заканчивается '.$m->expires_at->format('d.m.Y'));
                        });
                    } catch (\Throwable $e) {
                        logger()->warning('[registry] письмо не отправлено: '.$e->getMessage());
                    }
                }
                // 7-дневное напоминание закрывает и 30-дневное (если срок поставили «впритык»)
                $m->forceFill($days === 7 ? ['reminded_7_at' => $today, 'reminded_30_at' => $m->reminded_30_at ?? $today] : [$col => $today])->save();
                $sent++;
            }
        }

        $docs = PartnerDocument::with('partner')->where('terminated', false)->whereNull('reminded_at')
            ->whereBetween('valid_until', [$today, $today->copy()->addDays(30)])->get();
        foreach ($docs as $d) {
            Notifier::send(implode("\n", [
                '📄 <b>Документ с партнёром истекает '.$d->valid_until->format('d.m.Y').'</b>',
                Notifier::esc($d->partner?->name['ru'] ?? '').($d->number ? ' · № '.Notifier::esc($d->number) : ''),
                "{$admin}/registry/partners",
            ]));
            $d->forceFill(['reminded_at' => $today])->save();
            $sent++;
        }

        return ['expired' => $expired, 'reminders' => $sent];
    }

    private static function letter(Member $m, int $left): string
    {
        $name = $m->name['ru'] ?? '';
        return "Здравствуйте!\n\n"
            ."Срок членства «{$name}» в Ассоциации участников государственных закупок (свидетельство {$m->certificate_number}) "
            ."заканчивается {$m->expires_at->format('d.m.Y')} — через {$left} дн.\n\n"
            ."Чтобы членство не прервалось, оплатите взнос за следующий период. Если взнос уже оплачен — просто ответьте на это письмо.\n\n"
            ."Ассоциация участников государственных закупок (DXIU)\nhttps://dxu.uz";
    }
}

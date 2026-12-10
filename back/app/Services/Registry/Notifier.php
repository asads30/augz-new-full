<?php

namespace App\Services\Registry;

use App\Services\Shop\ShopBot;

/** Сообщения администратору реестра в Telegram (бот магазина). Без токена — тихо пропускает. */
class Notifier
{
    public static function send(string $html): bool
    {
        $bot = app(ShopBot::class);
        $chat = config('registry.telegram_chat_id') ?: config('shop.telegram.managers_chat_id');
        if (! $bot->enabled() || ! $chat) return false;
        $res = $bot->api('sendMessage', [
            'chat_id' => $chat, 'text' => $html, 'parse_mode' => 'HTML', 'disable_web_page_preview' => true,
        ]);
        return (bool) $res;
    }

    public static function esc(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

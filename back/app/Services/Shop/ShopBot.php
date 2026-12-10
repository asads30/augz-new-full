<?php

namespace App\Services\Shop;

use App\Models\Shop\BotSession;
use App\Models\Shop\CallbackRequest;
use App\Models\Shop\DownloadLink;
use App\Models\Shop\Order;
use App\Models\Shop\RelayMessage;
use App\Models\User;
use Illuminate\Support\Facades\Http;

/**
 * Telegram-бот магазина: один бот для клиентов (данные доставки, PDF, статусы)
 * и для группы менеджеров (карточки заказов, «Взять в работу», смена статусов, ответы клиентам).
 */
class ShopBot
{
    private array $texts;

    public function __construct()
    {
        $this->texts = json_decode(file_get_contents(resource_path('shop/bot_texts.json')), true);
    }

    public function enabled(): bool
    {
        return (bool) config('shop.telegram.token');
    }

    private function group(): string
    {
        return (string) config('shop.telegram.managers_chat_id');
    }

    public function api(string $method, array $params = []): array
    {
        if (! $this->enabled()) return [];
        $res = Http::timeout(15)->post('https://api.telegram.org/bot'.config('shop.telegram.token').'/'.$method, $params)->json() ?? [];
        if (! ($res['ok'] ?? false)) logger()->warning('[shop bot] '.$method.': '.($res['description'] ?? 'error'));
        // часть методов (setWebhook, answerCallbackQuery, setMessageReaction…) отвечает просто true
        $result = $res['result'] ?? [];
        return is_array($result) ? $result : ['ok' => (bool) $result];
    }

    /* ------------------------------ тексты ------------------------------ */

    private function t(string $loc, string $key, array $vars = []): string
    {
        $over = ShopSettings::get('bot_texts') ?? [];
        $s = $over["{$loc}.{$key}"] ?? ($this->texts[$loc][$key] ?? $this->texts['ru'][$key] ?? $key);
        foreach ($vars as $k => $v) $s = str_replace('{'.$k.'}', (string) $v, $s);
        return $s;
    }

    private static function loc(?string $l): string
    {
        return in_array($l, ['uz', 'en'], true) ? $l : 'ru';
    }

    private function itemsText(Order $o): string
    {
        return $o->items->map(fn ($i) => '• '.$i->title.($i->variant_label ? ' — '.$i->variant_label : '').' × '.$i->qty.' — '.Phone::sum($i->price * $i->qty))->implode("\n");
    }

    private function hours(): string
    {
        $h = ShopSettings::get('work_hours');
        return "Пн–Пт / Du–Ju / Mon–Fri {$h['from']}:00–{$h['to']}:00";
    }

    private static function esc(?string $s): string
    {
        return htmlspecialchars((string) $s, ENT_NOQUOTES);
    }

    /* ------------------------------ сессии ------------------------------ */

    private function session(int $chatId): BotSession
    {
        return BotSession::firstOrCreate(['chat_id' => $chatId], ['locale' => 'ru', 'state' => 'idle', 'data' => []]);
    }

    private function inlineKb(array $rows): array
    {
        return ['inline_keyboard' => $rows];
    }

    private function btn(string $text, string $data): array
    {
        return ['text' => $text, 'callback_data' => $data];
    }

    /* ------------------------------ входящие ------------------------------ */

    public function handleUpdate(array $u): void
    {
        if (isset($u['callback_query'])) {
            $this->onCallback($u['callback_query']);
            return;
        }
        $m = $u['message'] ?? null;
        if (! $m) return;
        $chat = $m['chat'];
        if ($this->group() && (string) $chat['id'] === $this->group()) {
            $this->onGroupMessage($m);
            return;
        }
        if (($chat['type'] ?? '') !== 'private') return;
        $this->onPrivateMessage($m);
    }

    private function onPrivateMessage(array $m): void
    {
        $chatId = (int) $m['chat']['id'];
        $sess = $this->session($chatId);
        $loc = self::loc($sess->locale);
        $d = $sess->data ?? [];
        $text = trim($m['text'] ?? '');

        if (str_starts_with($text, '/start')) {
            $token = trim(substr($text, 6));
            if ($token !== '') {
                $this->startWithToken($chatId, $m['from'] ?? [], $token);
                return;
            }
            $this->api('sendMessage', ['chat_id' => $chatId, 'text' => $this->t($loc, 'welcome'), 'reply_markup' => $this->langKb()]);
            return;
        }

        if (isset($m['location'])) {
            $d['lat'] = $m['location']['latitude'];
            $d['lng'] = $m['location']['longitude'];
            if ($sess->state === 'location') {
                $sess->update(['state' => 'note', 'data' => $d]);
                $this->api('sendMessage', ['chat_id' => $chatId, 'text' => $this->t($loc, 'addressNote'), 'reply_markup' => ['remove_keyboard' => true]]);
            } elseif ($sess->state === 'regionAddress') {
                $sess->update(['state' => 'phone', 'data' => $d]);
                $this->askPhone($chatId, $loc);
            }
            return;
        }

        if (isset($m['contact'])) {
            if ($sess->state !== 'phone') return;
            $phone = Phone::normalize($m['contact']['phone_number'] ?? '');
            if (! $phone) {
                $this->say($chatId, $this->t($loc, 'badPhone'));
                return;
            }
            $own = ($m['contact']['user_id'] ?? null) === ($m['from']['id'] ?? 0);
            $d['phone'] = $phone;
            if ($own) {
                $d['name'] = trim(($m['contact']['first_name'] ?? '').' '.($m['contact']['last_name'] ?? ''));
                $sess->update(['state' => 'confirm', 'data' => $d]);
                $this->showConfirm($chatId, $d, $loc);
            } else {
                $sess->update(['state' => 'name', 'data' => $d]);
                $this->askName($chatId, $loc);
            }
            return;
        }

        if ($text !== '') {
            switch ($sess->state) {
                case 'note':
                    $d['address_note'] = $text === '-' ? null : mb_substr($text, 0, 500);
                    $sess->update(['state' => 'phone', 'data' => $d]);
                    $this->askPhone($chatId, $loc);
                    return;
                case 'regionAddress':
                    $d['address'] = mb_substr($text, 0, 500);
                    $sess->update(['state' => 'phone', 'data' => $d]);
                    $this->askPhone($chatId, $loc);
                    return;
                case 'phone':
                    $phone = Phone::normalize($text);
                    if (! $phone) {
                        $this->say($chatId, $this->t($loc, 'badPhone'));
                        return;
                    }
                    $d['phone'] = $phone;
                    $sess->update(['state' => 'name', 'data' => $d]);
                    $this->askName($chatId, $loc);
                    return;
                case 'name':
                    $d['name'] = $text === $this->t($loc, 'btnMe')
                        ? trim(($m['from']['first_name'] ?? '').' '.($m['from']['last_name'] ?? ''))
                        : mb_substr($text, 0, 80);
                    $sess->update(['state' => 'confirm', 'data' => $d]);
                    $this->showConfirm($chatId, $d, $loc);
                    return;
            }
        }

        // свободный вопрос → менеджерам
        if ($sess->state === 'idle') $this->relayToManagers($m, $sess);
    }

    private function onCallback(array $q): void
    {
        $data = $q['data'] ?? '';
        $chatId = (int) ($q['message']['chat']['id'] ?? 0);
        $msgId = $q['message']['message_id'] ?? null;
        $answer = fn (string $text = '', bool $alert = false) => $this->api('answerCallbackQuery', array_filter(['callback_query_id' => $q['id'], 'text' => $text ?: null, 'show_alert' => $alert ?: null]));
        $dropKb = fn () => $msgId ? $this->api('editMessageReplyMarkup', ['chat_id' => $chatId, 'message_id' => $msgId, 'reply_markup' => ['inline_keyboard' => []]]) : null;

        // ---- группа менеджеров ----
        if ($this->group() && (string) $chatId === $this->group()) {
            [$user, $name] = $this->managerOf($q['from']);
            if (preg_match('/^take:(\d+)$/', $data, $mm)) {
                if (! $user) {
                    $answer('Привяжите свой Telegram ID в админке: Магазин → Настройки → Менеджеры', true);
                    return;
                }
                $taken = Order::where('id', $mm[1])->whereNull('manager_id')->update(['manager_id' => $user->id]);
                if (! $taken) {
                    $answer('Заказ уже взят другим менеджером', true);
                    return;
                }
                OrderService::log((int) $mm[1], "{$name} (tg)", 'taken');
                $answer('Заказ ваш');
                $this->postOrUpdateCard(Order::find($mm[1]));
                return;
            }
            if (preg_match('/^st:(\d+):(ready_for_pickup|completed)$/', $data, $mm)) {
                $order = Order::find($mm[1]);
                try {
                    OrderService::setStatus($order, $mm[2], "{$name} (tg)", $mm[2] === 'ready_for_pickup' ? ['ship_service' => 'Самовывоз'] : []);
                    $answer('Готово');
                } catch (\Throwable) {
                    $answer('Нельзя сменить статус', true);
                }
                $this->postOrUpdateCard($order->fresh());
                return;
            }
            if (preg_match('/^ship:(\d+)$/', $data, $mm)) {
                $answer();
                $msg = $this->api('sendMessage', [
                    'chat_id'      => $chatId,
                    'text'         => "Заказ №{$mm[1]}: ответьте на это сообщение — 1-я строка служба (Яндекс Доставка / CDEK Express / BTS), 2-я — трек-номер или ссылка, 3-я (необязательно) — тариф.",
                    'reply_markup' => ['force_reply' => true, 'selective' => true],
                ]);
                if (isset($msg['message_id'])) RelayMessage::create(['group_message_id' => $msg['message_id'], 'client_chat_id' => 0, 'order_id' => (int) $mm[1]]);
                return;
            }
            $answer();
            return;
        }

        // ---- клиент ----
        $sess = $this->session($chatId);
        $loc = self::loc($sess->locale);
        $answer();

        if ($data === 'lang') {
            $this->api('sendMessage', ['chat_id' => $chatId, 'text' => $this->t($loc, 'chooseLang'), 'reply_markup' => $this->langKb()]);
            return;
        }
        if (preg_match('/^setlang:(ru|uz|en)$/', $data, $mm)) {
            $loc = $mm[1];
            $sess->update(['locale' => $loc]);
            if ($sess->order_id) Order::where('id', $sess->order_id)->update(['bot_locale' => $loc]);
            match ($sess->state) {
                'method'  => $this->askMethod($chatId, $loc),
                'phone'   => $this->askPhone($chatId, $loc),
                'confirm' => $this->showConfirm($chatId, $sess->data ?? [], $loc),
                default   => $this->say($chatId, '✅ '.$this->t($loc, 'langName')),
            };
            return;
        }
        if (preg_match('/^m:(tashkent|region|pickup)$/', $data, $mm)) {
            if (! $sess->order_id) return;
            $dropKb();
            $d = ['method' => $mm[1]];
            if ($mm[1] === 'tashkent') {
                $sess->update(['state' => 'location', 'data' => $d]);
                $this->api('sendMessage', ['chat_id' => $chatId, 'text' => $this->t($loc, 'sendLocation'), 'reply_markup' => $this->locationKb($loc)]);
            } elseif ($mm[1] === 'region') {
                $sess->update(['state' => 'region', 'data' => $d]);
                $rows = array_chunk(array_map(fn ($r, $i) => $this->btn($r, "rg:{$i}"), $this->texts[$loc]['regions'], array_keys($this->texts[$loc]['regions'])), 2);
                $this->api('sendMessage', ['chat_id' => $chatId, 'text' => $this->t($loc, 'chooseRegion'), 'reply_markup' => $this->inlineKb($rows)]);
            } else {
                $this->say($chatId, $this->t($loc, 'pickupInfo', ['address' => ShopSettings::get('pickup_address')[$loc] ?? '', 'hours' => $this->hours()]));
                $sess->update(['state' => 'phone', 'data' => $d]);
                $this->askPhone($chatId, $loc);
            }
            return;
        }
        if (preg_match('/^rg:(\d+)$/', $data, $mm)) {
            $dropKb();
            $d = $sess->data ?? [];
            $d['region'] = $this->texts[$loc]['regions'][(int) $mm[1]] ?? '';
            $sess->update(['state' => 'regionAddress', 'data' => $d]);
            $this->api('sendMessage', ['chat_id' => $chatId, 'text' => $d['region']."\n\n".$this->t($loc, 'regionAddress'), 'reply_markup' => $this->locationKb($loc)]);
            return;
        }
        if ($data === 'edit') {
            $dropKb();
            $sess->update(['state' => 'method', 'data' => []]);
            $this->askMethod($chatId, $loc);
            return;
        }
        if ($data === 'ok') {
            if ($sess->state !== 'confirm' || ! $sess->order_id) return;
            $dropKb();
            $this->finishDelivery($chatId, $sess, $loc);
            return;
        }
        if (preg_match('/^newlink:(\d+)$/', $data, $mm)) {
            $order = Order::find($mm[1]);
            if (! $order || (int) $order->tg_chat_id !== $chatId || ! $order->paid_at || $order->status === 'cancelled') return;
            $usable = $order->downloads()->get()->contains(fn ($l) => $l->usable());
            if ($usable) {
                $this->say($chatId, $this->t($loc, 'linksStillValid'));
            } else {
                OrderService::issueDownloads($order, 'client (bot)');
            }
            $this->sendDownloads($chatId, $order, $loc);
        }
    }

    /* ------------------------------ шаги клиента ------------------------------ */

    private function say(int|string $chatId, string $text, array $extra = []): array
    {
        return $this->api('sendMessage', ['chat_id' => $chatId, 'text' => $text] + $extra);
    }

    private function langKb(): array
    {
        return $this->inlineKb([[$this->btn('🇷🇺 Русский', 'setlang:ru'), $this->btn("🇺🇿 O'zbekcha", 'setlang:uz'), $this->btn('🇬🇧 English', 'setlang:en')]]);
    }

    private function locationKb(string $loc): array
    {
        return ['keyboard' => [[['text' => $this->t($loc, 'btnLocation'), 'request_location' => true]]], 'resize_keyboard' => true, 'one_time_keyboard' => true];
    }

    private function askMethod(int $chatId, string $loc): void
    {
        $this->say($chatId, $this->t($loc, 'howToReceive'), ['reply_markup' => $this->inlineKb([
            [$this->btn($this->t($loc, 'mTashkent'), 'm:tashkent')],
            [$this->btn($this->t($loc, 'mRegion'), 'm:region')],
            [$this->btn($this->t($loc, 'mPickup'), 'm:pickup')],
        ])]);
    }

    private function askPhone(int $chatId, string $loc): void
    {
        $this->say($chatId, $this->t($loc, 'askPhone'), ['reply_markup' => [
            'keyboard' => [[['text' => $this->t($loc, 'btnShare'), 'request_contact' => true]]], 'resize_keyboard' => true, 'one_time_keyboard' => true,
        ]]);
    }

    private function askName(int $chatId, string $loc): void
    {
        $this->say($chatId, $this->t($loc, 'askName'), ['reply_markup' => [
            'keyboard' => [[['text' => $this->t($loc, 'btnMe')]]], 'resize_keyboard' => true, 'one_time_keyboard' => true,
        ]]);
    }

    private function summary(array $d, string $loc): string
    {
        $methods = ['tashkent' => 'mTashkent', 'region' => 'mRegion', 'pickup' => 'mPickup'];
        $lines = [];
        if (isset($d['method'])) $lines[] = $this->t($loc, 'lMethod').': '.$this->t($loc, $methods[$d['method']]);
        if (! empty($d['region'])) $lines[] = $this->t($loc, 'lRegion').': '.$d['region'];
        if (($d['method'] ?? '') === 'pickup') $lines[] = $this->t($loc, 'lAddress').': '.(ShopSettings::get('pickup_address')[$loc] ?? '');
        if (! empty($d['address'])) $lines[] = $this->t($loc, 'lAddress').': '.$d['address'];
        if (! empty($d['address_note'])) $lines[] = $this->t($loc, 'lAddress').' (+): '.$d['address_note'];
        if (! empty($d['lat'])) $lines[] = $this->t($loc, 'lLocation').': ✅';
        if (! empty($d['phone'])) $lines[] = $this->t($loc, 'lPhone').': '.Phone::format($d['phone']);
        if (! empty($d['name'])) $lines[] = $this->t($loc, 'lName').': '.$d['name'];
        return implode("\n", $lines);
    }

    private function showConfirm(int $chatId, array $d, string $loc): void
    {
        $this->say($chatId, '👌', ['reply_markup' => ['remove_keyboard' => true]]);
        $this->say($chatId, $this->t($loc, 'confirm', ['summary' => $this->summary($d, $loc)]), ['reply_markup' => $this->inlineKb([[
            $this->btn($this->t($loc, 'btnOk'), 'ok'), $this->btn($this->t($loc, 'btnEdit'), 'edit'),
        ]])]);
    }

    private function startWithToken(int $chatId, array $from, string $token): void
    {
        $sess = $this->session($chatId);
        $order = Order::with('items')->where('token', $token)->first();
        $loc = self::loc($order?->locale ?? $sess->locale);
        if (! $order) {
            $this->say($chatId, $this->t($loc, 'orderNotFound'));
            return;
        }
        if (! $order->paid_at) {
            $this->say($chatId, $this->t($loc, 'orderNotPaid', ['n' => $order->id]));
            return;
        }
        $order->update(['tg_chat_id' => $chatId, 'tg_username' => $from['username'] ?? null, 'bot_locale' => $loc]);
        $sess->update(['order_id' => $order->id, 'locale' => $loc, 'state' => 'idle', 'data' => []]);
        OrderService::log($order->id, 'client', 'bot_opened');

        $this->say($chatId, $this->t($loc, 'orderPaid', [
            'n' => $order->id, 'provider' => match ($order->provider) { 'payme' => 'Payme', 'click' => 'Click', default => 'DXU' },
            'items' => $this->itemsText($order), 'total' => Phone::sum($order->total, $loc),
        ]), ['reply_markup' => $this->inlineKb([[$this->btn($this->t($loc, 'btnLang'), 'lang')]])]);

        if ($order->has_digital) $this->sendDownloads($chatId, $order, $loc);
        if (! $order->has_physical) {
            $this->say($chatId, $this->t($loc, 'digitalOnlyDone'));
            return;
        }
        if ($order->delivery_data_at) {
            $this->say($chatId, $this->t($loc, 'already', ['n' => $order->id, 'status' => $this->texts[$loc]['status'][$order->status] ?? $order->status]));
            return;
        }
        $sess->update(['state' => 'method']);
        $this->askMethod($chatId, $loc);
    }

    private function sendDownloads(int $chatId, Order $order, string $loc): void
    {
        $links = DownloadLink::where('order_id', $order->id)->where('revoked', false)->orderBy('id')->get();
        if ($links->isEmpty()) return;
        $rows = $links->map(fn ($l) => [['text' => mb_substr('⬇️ '.$l->title, 0, 60), 'url' => rtrim(config('shop.api_url'), '/').'/api/shop/d/'.$l->token]])->all();
        $rows[] = [$this->btn($this->t($loc, 'btnNewLink'), "newlink:{$order->id}")];
        $this->say($chatId, $this->t($loc, 'downloads', ['days' => ShopSettings::get('download_ttl_days'), 'limit' => ShopSettings::get('download_limit')]), ['reply_markup' => $this->inlineKb($rows)]);
    }

    private function finishDelivery(int $chatId, BotSession $sess, string $loc): void
    {
        $order = Order::find($sess->order_id);
        if (! $order || $order->delivery_data_at) return;
        $d = $sess->data ?? [];
        $order->update([
            'delivery_method' => $d['method'] ?? null,
            'region'          => $d['region'] ?? null,
            'address'         => $d['address'] ?? null,
            'address_note'    => $d['address_note'] ?? null,
            'lat'             => $d['lat'] ?? null,
            'lng'             => $d['lng'] ?? null,
            'recipient_phone' => $d['phone'] ?? null,
            'recipient_name'  => $d['name'] ?? null,
            'delivery_data_at' => now(),
        ]);
        OrderService::setStatus($order, 'new', 'client (bot)');
        $sess->update(['state' => 'idle', 'data' => []]);
        $this->say($chatId, $this->t($loc, 'thanks'));
        if (! ShopSettings::isWorkingTime()) $this->say($chatId, $this->t($loc, 'offHours'));
        if (($d['method'] ?? '') === 'pickup') $this->api('sendLocation', ['chat_id' => $chatId, 'latitude' => ShopSettings::get('pickup_lat'), 'longitude' => ShopSettings::get('pickup_lng')]);
        $this->postOrUpdateCard($order->fresh());
        Ga4::event($order->utm['_ga'] ?? null, 'delivery_data_sent', ['order_id' => (string) $order->id, 'method' => $d['method'] ?? '']);
    }

    private function relayToManagers(array $m, BotSession $sess): void
    {
        if (! $this->group()) return;
        $from = $m['from'] ?? [];
        $who = trim(($from['first_name'] ?? '').' '.($from['last_name'] ?? '')).(isset($from['username']) ? ' @'.$from['username'] : '');
        $head = $this->say($this->group(), "💬 Вопрос от клиента {$who}".($sess->order_id ? " · заказ №{$sess->order_id}" : '')."\nОтветьте на это или следующее сообщение — ответ уйдёт клиенту.");
        $copy = $this->api('copyMessage', ['chat_id' => $this->group(), 'from_chat_id' => $m['chat']['id'], 'message_id' => $m['message_id']]);
        foreach ([$head['message_id'] ?? null, $copy['message_id'] ?? null] as $mid) {
            if ($mid) RelayMessage::create(['group_message_id' => $mid, 'client_chat_id' => $m['chat']['id'], 'order_id' => $sess->order_id]);
        }
        $this->say($m['chat']['id'], $this->t(self::loc($sess->locale), 'questionSent'));
    }

    /* ------------------------------ менеджеры ------------------------------ */

    private function managerOf(array $from): array
    {
        $u = User::where('tg_user_id', $from['id'] ?? 0)->first();
        return [$u, $u?->name ?? trim(($from['first_name'] ?? '').' '.($from['last_name'] ?? ''))];
    }

    private function onGroupMessage(array $m): void
    {
        $replyTo = $m['reply_to_message']['message_id'] ?? null;
        if (! $replyTo) return;
        $relay = RelayMessage::where('group_message_id', $replyTo)->first();
        if (! $relay) return;
        [, $name] = $this->managerOf($m['from'] ?? []);

        if ((int) $relay->client_chat_id === 0 && $relay->order_id) {
            $lines = array_map('trim', explode("\n", $m['text'] ?? ''));
            $order = Order::find($relay->order_id);
            try {
                OrderService::setStatus($order, 'shipped', "{$name} (tg)", [
                    'ship_service' => ($lines[0] ?? '') ?: null, 'tracking' => ($lines[1] ?? '') ?: null, 'ship_tariff' => ($lines[2] ?? '') ?: null,
                ]);
                $this->api('setMessageReaction', ['chat_id' => $m['chat']['id'], 'message_id' => $m['message_id'], 'reaction' => [['type' => 'emoji', 'emoji' => '👍']]]);
            } catch (\Throwable) {
                $this->say($m['chat']['id'], 'Не удалось сменить статус — проверьте заказ в админке.');
            }
            $this->postOrUpdateCard($order->fresh());
            return;
        }

        $sess = $this->session((int) $relay->client_chat_id);
        $loc = self::loc($sess->locale);
        if (isset($m['text'])) {
            $this->say($relay->client_chat_id, $this->t($loc, 'fromManager', ['text' => $m['text']]));
        } else {
            $this->api('copyMessage', ['chat_id' => $relay->client_chat_id, 'from_chat_id' => $m['chat']['id'], 'message_id' => $m['message_id']]);
        }
        if ($relay->order_id) OrderService::log($relay->order_id, "{$name} (tg)", 'replied', ['text' => $m['text'] ?? '[media]']);
        $this->api('setMessageReaction', ['chat_id' => $m['chat']['id'], 'message_id' => $m['message_id'], 'reaction' => [['type' => 'emoji', 'emoji' => '👍']]]);
    }

    private const STATUS_RU = [
        'unpaid' => 'Не оплачен', 'paid_awaiting_data' => 'Оплачен, ждём данные', 'new' => 'Новый', 'shipped' => 'Передан в доставку',
        'ready_for_pickup' => 'Готов к выдаче', 'completed' => 'Выполнен', 'cancelled' => 'Отменён',
    ];
    private const METHOD_RU = ['tashkent' => 'Доставка по Ташкенту', 'region' => 'Доставка в регион', 'pickup' => 'Самовывоз'];

    private function card(Order $o): array
    {
        $o->loadMissing('items', 'manager');
        $utm = $o->utm ?? [];
        $utmStr = implode(' / ', array_filter([$utm['utm_source'] ?? null, $utm['utm_medium'] ?? null, $utm['utm_campaign'] ?? null]));
        $admin = rtrim(config('shop.admin_url'), '/')."/shop/orders/{$o->id}";
        $l = [
            "🧾 <b>Заказ №{$o->id}</b> · ".self::STATUS_RU[$o->status],
            '💳 Оплачено '.(match ($o->provider) { 'payme' => 'Payme', 'click' => 'Click', default => 'менеджеру' }).' · '.Phone::sum($o->total),
            '',
            self::esc($this->itemsText($o)),
            '',
        ];
        if ($o->has_physical) {
            if ($o->delivery_method) $l[] = '🚚 '.self::METHOD_RU[$o->delivery_method];
            if ($o->region) $l[] = '📍 '.self::esc($o->region);
            if ($o->address) $l[] = '🏠 '.self::esc($o->address);
            if ($o->address_note) $l[] = 'ℹ️ '.self::esc($o->address_note);
            if ($o->lat) $l[] = "🗺 <a href=\"https://yandex.uz/maps/?pt={$o->lng},{$o->lat}&z=17&l=map\">Яндекс Карты</a> · <a href=\"https://maps.google.com/?q={$o->lat},{$o->lng}\">Google</a>";
            if ($o->recipient_name || $o->recipient_phone) $l[] = '👤 '.self::esc($o->recipient_name).' '.Phone::format($o->recipient_phone);
        } else {
            $l[] = '📥 Только электронные версии — выданы автоматически';
        }
        $l[] = '📞 Телефон с сайта: '.Phone::format($o->phone);
        if ($o->tg_username) $l[] = '✈️ Telegram: @'.self::esc($o->tg_username);
        if ($utmStr || $o->referrer) $l[] = '📊 Источник: '.self::esc($utmStr ?: $o->referrer);
        if ($o->ship_service) $l[] = '📦 '.self::esc($o->ship_service.' '.$o->tracking);
        if ($o->manager) $l[] = '👷 В работе: '.self::esc($o->manager->name);
        $l[] = "🔗 <a href=\"{$admin}\">Открыть в админке</a>";

        $kb = [];
        if (! $o->manager_id && ! in_array($o->status, ['completed', 'cancelled'], true)) $kb[] = [$this->btn('🙋 Взять в работу', "take:{$o->id}")];
        if ($o->has_physical && in_array($o->status, ['new', 'paid_awaiting_data'], true)) {
            $kb[] = [$this->btn('🚚 Передан в доставку', "ship:{$o->id}")];
            $kb[] = [$this->btn('🏢 Готов к выдаче', "st:{$o->id}:ready_for_pickup")];
        }
        if (in_array($o->status, ['shipped', 'ready_for_pickup'], true)) $kb[] = [$this->btn('✅ Выполнен', "st:{$o->id}:completed")];
        return [implode("\n", $l), $this->inlineKb($kb)];
    }

    public function postOrUpdateCard(Order $o): void
    {
        if (! $this->enabled() || ! $this->group()) return;
        [$text, $kb] = $this->card($o);
        $params = ['chat_id' => $this->group(), 'text' => $text, 'parse_mode' => 'HTML', 'reply_markup' => $kb, 'link_preview_options' => ['is_disabled' => true]];
        if ($o->group_message_id) {
            $res = Http::post('https://api.telegram.org/bot'.config('shop.telegram.token').'/editMessageText', $params + ['message_id' => $o->group_message_id])->json();
            if (($res['ok'] ?? false) || str_contains($res['description'] ?? '', 'not modified')) return;
        }
        if ($o->lat && $o->lng) $this->api('sendLocation', ['chat_id' => $this->group(), 'latitude' => $o->lat, 'longitude' => $o->lng]);
        $msg = $this->api('sendMessage', $params);
        if (isset($msg['message_id'])) $o->update(['group_message_id' => $msg['message_id']]);
    }

    /* ------------------------------ события магазина ------------------------------ */

    public function onPaid(Order $o): void
    {
        // электронные заказы — сразу в группу; печатные — после данных из бота
        if (! $o->has_physical) $this->postOrUpdateCard($o);
    }

    public function onStatus(Order $o): void
    {
        if ($o->group_message_id) $this->postOrUpdateCard($o);
        if (! $o->tg_chat_id || ! $this->enabled()) return;
        $loc = self::loc($o->bot_locale ?? $o->locale);
        $chat = (int) $o->tg_chat_id;
        switch ($o->status) {
            case 'shipped':
                $tracking = $o->tracking ? (preg_match('/^https?:/', $o->tracking) ? $o->tracking : 'Трек / Trek / Tracking: '.$o->tracking) : '';
                $this->say($chat, $this->t($loc, 'stShipped', ['n' => $o->id, 'service' => $o->ship_service ?: '—', 'tracking' => $tracking]));
                break;
            case 'ready_for_pickup':
                $this->say($chat, $this->t($loc, 'stPickup', ['n' => $o->id, 'address' => ShopSettings::get('pickup_address')[$loc] ?? '', 'hours' => $this->hours()]));
                $this->api('sendLocation', ['chat_id' => $chat, 'latitude' => ShopSettings::get('pickup_lat'), 'longitude' => ShopSettings::get('pickup_lng')]);
                break;
            case 'completed':
                if ($o->has_physical) $this->say($chat, $this->t($loc, 'stDone', ['n' => $o->id]));
                break;
            case 'cancelled':
                if ($o->paid_at) $this->say($chat, $this->t($loc, 'stCancelled', ['n' => $o->id, 'reason' => (string) $o->cancel_reason]));
                break;
        }
    }

    public function onMissingData(Order $o): void
    {
        if (! $this->enabled() || ! $this->group()) return;
        $o->loadMissing('items');
        $bot = config('shop.telegram.username');
        $this->say($this->group(),
            "⚠️ <b>Оплачен, данных нет</b> · заказ №{$o->id}\n".self::esc($this->itemsText($o))."\n\n📞 ".Phone::format($o->phone)." — позвоните и пришлите ссылку на бот:\nhttps://t.me/{$bot}?start={$o->token}",
            ['parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true]],
        );
    }

    /** Режим заявок: новый заказ с сайта — менеджеру нужно позвонить и принять оплату. */
    public function onNewRequest(Order $o): void
    {
        if (! $this->enabled() || ! $this->group()) return;
        $o->loadMissing('items');
        $utm = $o->utm ?? [];
        $admin = rtrim(config('shop.admin_url'), '/')."/shop/orders/{$o->id}";
        $this->say($this->group(),
            "🛒 <b>Новая заявка №{$o->id}</b> · ".number_format($o->total, 0, '.', ' ')." сум\n".self::esc($this->itemsText($o))
            ."\n\n📞 ".Phone::format($o->phone).' — позвоните и примите оплату'
            .(! empty($utm['utm_source']) ? "\n📊 ".self::esc($utm['utm_source'].' / '.($utm['utm_campaign'] ?? '')) : '')
            ."\n\n<a href=\"{$admin}\">Открыть в админке</a>",
            ['parse_mode' => 'HTML', 'link_preview_options' => ['is_disabled' => true]],
        );
    }

    public function onCallbackRequest(CallbackRequest $c): void
    {
        if (! $this->enabled() || ! $this->group()) return;
        $utm = $c->utm ?? [];
        $this->say($this->group(), '📞 <b>Перезвоните мне</b> (магазин)'."\n".self::esc($c->name).' · '.Phone::format($c->phone)
            .(! empty($utm['utm_source']) ? "\n📊 ".self::esc($utm['utm_source'].' / '.($utm['utm_campaign'] ?? '')) : ''), ['parse_mode' => 'HTML']);
    }

    public function onDownloadsReissued(Order $o): void
    {
        if ($o->tg_chat_id) $this->sendDownloads((int) $o->tg_chat_id, $o, self::loc($o->bot_locale ?? $o->locale));
    }
}

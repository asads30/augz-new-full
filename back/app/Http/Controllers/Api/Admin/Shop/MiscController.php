<?php

namespace App\Http\Controllers\Api\Admin\Shop;

use App\Http\Controllers\Controller;
use App\Models\Shop\CallbackRequest;
use App\Models\User;
use App\Services\Shop\ShopException;
use App\Services\Shop\ShopSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class MiscController extends Controller
{
    public function callbacks(): JsonResponse
    {
        return response()->json(['data' => CallbackRequest::orderByDesc('id')->limit(200)->get()]);
    }

    public function callbackHandled(CallbackRequest $callback): JsonResponse
    {
        $callback->update(['handled' => true]);
        return response()->json($callback);
    }

    public function settings(Request $r): JsonResponse
    {
        ProductController::adminOnly($r);
        return response()->json([
            'settings'     => ShopSettings::all(),
            'integrations' => [
                'click'         => (bool) config('shop.click.secret_key'),
                'payme'         => (bool) config('shop.payme.key'),
                'payme_test'    => (bool) config('shop.payme.test'),
                'telegram'      => (bool) config('shop.telegram.token'),
                'managers_chat' => (bool) config('shop.telegram.managers_chat_id'),
                'fake_pay'      => (bool) config('shop.fake_pay'),
            ],
        ]);
    }

    public function saveSettings(Request $r): JsonResponse
    {
        ProductController::adminOnly($r);
        return response()->json(ShopSettings::save((array) $r->input('settings', [])));
    }

    /** Менеджеры: все пользователи админки с ролью и Telegram ID (для «Взять в работу»). */
    public function users(): JsonResponse
    {
        return response()->json(['data' => User::orderBy('id')->get(['id', 'name', 'email', 'role', 'tg_user_id'])]);
    }

    public function saveUser(Request $r): JsonResponse
    {
        ProductController::adminOnly($r);
        $v = Validator::make($r->all(), [
            'id' => ['nullable', 'integer', 'exists:users,id'], 'name' => ['required', 'string'],
            'email' => ['required', 'email', 'unique:users,email'.($r->input('id') ? ','.$r->input('id') : '')],
            'role' => ['required', 'in:admin,manager,registry'], 'tg_user_id' => ['nullable', 'regex:/^\d+$/'],
            'password' => [$r->input('id') ? 'nullable' : 'required', 'string', 'min:8'],
        ]);
        if ($v->fails()) throw new ShopException('validation: '.$v->errors()->first(), 422);
        $d = $v->validated();
        $row = ['name' => $d['name'], 'email' => $d['email'], 'role' => $d['role'], 'tg_user_id' => ($d['tg_user_id'] ?? null) ?: null];
        if (! empty($d['password'])) $row['password'] = $d['password'];
        $user = ! empty($d['id']) ? tap(User::find($d['id']))->update($row) : User::create($row);
        return response()->json($user->only(['id', 'name', 'email', 'role', 'tg_user_id']));
    }

    public function me(Request $r): JsonResponse
    {
        return response()->json($r->user()->only(['id', 'name', 'email', 'role']) + ['payment_mode' => config('shop.payment_mode')]);
    }
}

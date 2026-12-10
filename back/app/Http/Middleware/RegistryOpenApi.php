<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Открытый JSON-API реестра: выключен (404), пока не задан REGISTRY_OPEN_API=true.
 * Если заданы ключи REGISTRY_OPEN_API_KEYS — нужен заголовок X-Api-Key.
 */
class RegistryOpenApi
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(config('registry.open_api.enabled'), 404);
        $keys = config('registry.open_api.keys', []);
        if ($keys) {
            $given = (string) $request->header('X-Api-Key', '');
            $ok = $given !== '' && collect($keys)->contains(fn ($k) => hash_equals($k, $given));
            if (! $ok) return response()->json(['message' => 'Нужен действующий X-Api-Key'], 401);
        }
        $response = $next($request);
        $response->headers->set('Access-Control-Allow-Origin', '*');
        $response->headers->set('Cache-Control', 'public, max-age=300');
        return $response;
    }
}

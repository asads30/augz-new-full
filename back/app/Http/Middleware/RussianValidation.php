<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Сообщения валидации по-русски (lang/ru) — для экранов админки, где их читает человек. */
class RussianValidation
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale('ru');
        return $next($request);
    }
}

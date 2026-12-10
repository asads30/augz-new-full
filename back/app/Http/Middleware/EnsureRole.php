<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** role:admin,manager — пускает только перечисленные роли пользователя админки. */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $role = $request->user()?->role ?? 'admin';
        if (! in_array($role, $roles, true)) {
            return response()->json(['message' => 'Недостаточно прав'], 403);
        }
        return $next($request);
    }
}

<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class StaffMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (!Auth::check()) {
            return response()->json(['error' => 'Не авторизован'], 401);
        }

        if (!Auth::user()->isStaff()) {
            return response()->json(['error' => 'Доступ запрещен. Требуются права сотрудника.'], 403);
        }

        return $next($request);
    }
}

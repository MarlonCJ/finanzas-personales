<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Money;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApplyUserSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('instalar*')) {
            return $next($request);
        }

        try {
            $user = $request->user();
            Money::setDefaultShowDecimals($user !== null && $user->effectiveSetting()->show_decimals);
        } catch (Throwable) {
            Money::setDefaultShowDecimals(false);
        }

        return $next($request);
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Money;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApplyUserSettings
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        Money::setDefaultShowDecimals($user !== null && $user->effectiveSetting()->show_decimals);

        return $next($request);
    }
}

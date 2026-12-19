<?php

declare(strict_types=1);

namespace Lowel\Telepath\Http\Middlewares\Buttons;

use Closure;
use Illuminate\Http\Request;
use Lowel\Telepath\Facades\SpiritBox;
use Lowel\Telepath\Facades\SpiritBoxAsync;

class AnswerCallbackQueryMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        if ((bool) config('telepath.async')) {
            SpiritBoxAsync::answerCallbackQuery();
        } else {
            SpiritBox::answerCallbackQuery();
        }

        $response = $next($request);

        return $response ?? response(status: 200);
    }
}

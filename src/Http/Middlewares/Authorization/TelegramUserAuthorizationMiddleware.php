<?php

declare(strict_types=1);

namespace Lowel\Telepath\Http\Middlewares\Authorization;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Lowel\Telepath\Exceptions\UpdateNotFoundInCurrentContextException;
use Lowel\Telepath\Exceptions\UserNotFoundInCurrentContextException;
use Lowel\Telepath\Facades\Extrasense;
use Lowel\Telepath\Models\TgUser;

class TelegramUserAuthorizationMiddleware
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next)
    {
        try {
            $rawUser = Extrasense::user();
        } catch (UpdateNotFoundInCurrentContextException|UserNotFoundInCurrentContextException) {
            return $next($request);
        }

        $data = [
            'first_name' => $rawUser->firstName,
            'last_name' => $rawUser->lastName,
            'username' => $rawUser->username,
            'language_code' => $rawUser->languageCode ?? 'en',
            'is_bot' => $rawUser->isBot,
        ];

        $tgUser = TgUser::firstOrNew(['telegram_id' => $rawUser->id]);

        // Database drivers return the boolean column as int, so cast it for the dirty comparison.
        $tgUser->mergeCasts(['is_bot' => 'boolean']);

        $tgUser->fill($data);

        if (! $tgUser->exists || $tgUser->isDirty()) {
            $tgUser->save();
        }

        Auth::guard('telegram')->setUser($tgUser);

        return $next($request);
    }
}

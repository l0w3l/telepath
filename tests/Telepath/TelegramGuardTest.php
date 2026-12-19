<?php

use Illuminate\Support\Facades\Auth;
use Lowel\Telepath\Exceptions\UpdateNotFoundInCurrentContextException;
use Lowel\Telepath\Facades\Telepath;
use Lowel\Telepath\Http\Guards\TelegramGuard;
use Lowel\Telepath\Models\TgUser;
use Phptg\BotApi\Type\Update\Update;

test('telegram guard resolves update lazily from current context', function (): void {
    config()->set('auth.guards.telegram', ['driver' => 'telegram']);

    $this->updatesMockBuilder->addMessage('hello');

    $update = $this->updatesMockBuilder->getUpdates()[0];
    $userId = $update->message->from->id;

    TgUser::create([
        'telegram_id' => $userId,
        'first_name' => 'TestUser',
        'is_bot' => false,
    ]);

    $resolvedUserId = null;

    $this->withinTelegramRoutes(function () use (&$resolvedUserId): void {
        Telepath::onMessage(function () use (&$resolvedUserId): void {
            $resolvedUserId = Auth::guard('telegram')->id();
        }, 'hello');
    });

    $this->dispatchTelegramUpdates();

    expect($resolvedUserId)->toBe($userId);
});

test('telegram guard can be resolved outside telegram context and fails only when user is requested', function (): void {
    config()->set('auth.guards.telegram', ['driver' => 'telegram']);

    $guard = Auth::guard('telegram');

    expect($guard)->toBeInstanceOf(TelegramGuard::class)
        ->and(fn () => $guard->user())->toThrow(UpdateNotFoundInCurrentContextException::class);
});

test('telegram guard uses an explicitly provided update', function (): void {
    $this->updatesMockBuilder->addMessage('hello');

    $update = $this->updatesMockBuilder->getUpdates()[0];
    $userId = $update->message->from->id;

    TgUser::create([
        'telegram_id' => $userId,
        'first_name' => 'TestUser',
        'is_bot' => false,
    ]);

    $guard = new TelegramGuard($update);

    expect($guard->id())->toBe($userId);
});

test('telegram guard resolves different users for sequential updates in the same application', function (): void {
    config()->set('auth.guards.telegram', ['driver' => 'telegram']);

    $makeUpdate = static function (int $updateId, int $userId): Update {
        return Update::fromJson(json_encode([
            'update_id' => $updateId,
            'message' => [
                'message_id' => $updateId,
                'from' => [
                    'id' => $userId,
                    'is_bot' => false,
                    'first_name' => 'User '.$userId,
                ],
                'chat' => [
                    'id' => $userId,
                    'type' => 'private',
                ],
                'date' => time(),
                'text' => 'hello',
            ],
        ], JSON_THROW_ON_ERROR));
    };

    $firstUpdate = $makeUpdate(3001, 111);
    $secondUpdate = $makeUpdate(3002, 222);

    foreach ([111, 222] as $userId) {
        TgUser::create([
            'telegram_id' => $userId,
            'first_name' => 'User '.$userId,
            'is_bot' => false,
        ]);
    }

    $resolvedUserIds = [];
    $hasUserBeforeResolve = [];

    $guard = Auth::guard('telegram');

    $this->withinTelegramRoutes(function () use (&$resolvedUserIds, &$hasUserBeforeResolve): void {
        Telepath::onMessage(function () use (&$resolvedUserIds, &$hasUserBeforeResolve): void {
            $guard = Auth::guard('telegram');

            $hasUserBeforeResolve[] = $guard->hasUser();
            $resolvedUserIds[] = $guard->id();
        }, 'hello');
    });

    $this->dispatchTelegramUpdate($firstUpdate);
    $this->dispatchTelegramUpdate($secondUpdate);

    expect(Auth::guard('telegram'))->toBe($guard)
        ->and($hasUserBeforeResolve)->toBe([false, false])
        ->and($resolvedUserIds)->toBe([111, 222]);
});

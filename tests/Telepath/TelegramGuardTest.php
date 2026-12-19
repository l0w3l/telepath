<?php

use Illuminate\Support\Facades\Auth;
use Lowel\Telepath\Exceptions\UpdateNotFoundInCurrentContextException;
use Lowel\Telepath\Facades\Telepath;
use Lowel\Telepath\Http\Guards\TelegramGuard;
use Lowel\Telepath\Models\TgUser;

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

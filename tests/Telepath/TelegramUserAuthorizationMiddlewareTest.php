<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Lowel\Telepath\Facades\Telepath;
use Lowel\Telepath\Http\Middlewares\Authorization\TelegramUserAuthorizationMiddleware;
use Lowel\Telepath\Models\TgUser;
use Phptg\BotApi\Type\Update\Update;

test('authorization middleware skips updates for unchanged users and updates changed ones', function (): void {
    config()->set('auth.guards.telegram', ['driver' => 'telegram']);

    $makeUpdate = static function (int $updateId, string $username): Update {
        return Update::fromJson(json_encode([
            'update_id' => $updateId,
            'message' => [
                'message_id' => $updateId,
                'from' => [
                    'id' => 7001,
                    'is_bot' => false,
                    'first_name' => 'Alice',
                    'username' => $username,
                    'language_code' => 'en',
                ],
                'chat' => [
                    'id' => 7001,
                    'type' => 'private',
                ],
                'date' => time(),
                'text' => 'hello',
            ],
        ], JSON_THROW_ON_ERROR));
    };

    $guardIds = [];

    $this->withinTelegramRoutes(function () use (&$guardIds): void {
        Telepath::onMessage(function () use (&$guardIds): void {
            $guardIds[] = Auth::guard('telegram')->id();
        }, 'hello')->middleware(TelegramUserAuthorizationMiddleware::class);
    });

    $writeQueries = [];

    DB::listen(function ($query) use (&$writeQueries): void {
        $sql = strtolower(ltrim($query->sql));

        if (str_starts_with($sql, 'insert ') || str_starts_with($sql, 'update ')) {
            $writeQueries[] = $sql;
        }
    });

    $update = $makeUpdate(7000, 'alice');

    $this->dispatchTelegramUpdate($update);

    expect($writeQueries)->toHaveCount(1)
        ->and($writeQueries[0])->toStartWith('insert ')
        ->and($guardIds)->toBe([7001])
        ->and(TgUser::where('telegram_id', 7001)->value('username'))->toBe('alice');

    $writeQueries = [];

    $this->dispatchTelegramUpdate($update);

    expect($writeQueries)->toBeEmpty()
        ->and($guardIds)->toBe([7001, 7001])
        ->and(TgUser::where('telegram_id', 7001)->count())->toBe(1);

    $writeQueries = [];

    $this->dispatchTelegramUpdate($makeUpdate(7001, 'alice_renamed'));

    expect($writeQueries)->toHaveCount(1)
        ->and($writeQueries[0])->toStartWith('update ')
        ->and($guardIds)->toBe([7001, 7001, 7001])
        ->and(TgUser::where('telegram_id', 7001)->value('username'))->toBe('alice_renamed')
        ->and(TgUser::where('telegram_id', 7001)->count())->toBe(1);
});

test('authorization middleware passes through updates without a user', function (): void {
    $this->updatesMockBuilder->addPoll();

    $called = false;

    $this->withinTelegramRoutes(function () use (&$called): void {
        Telepath::onPoll(function () use (&$called): void {
            $called = true;
        })->middleware(TelegramUserAuthorizationMiddleware::class);
    });

    $this->dispatchTelegramUpdates();

    expect($called)->toBeTrue();
});

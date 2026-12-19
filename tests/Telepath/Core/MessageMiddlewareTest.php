<?php

use Lowel\Telepath\Facades\Telepath;
use Lowel\Telepath\Http\Middlewares\Messages\Type\GroupChatMiddleware;
use Lowel\Telepath\Http\Middlewares\Messages\Type\PrivateChatMiddleware;
use Lowel\Telepath\Http\Middlewares\Messages\Type\PrivateExcludeChatMiddleware;

test('private chat middleware allows private message through', function (): void {
    $called = false;

    $this->updatesMockBuilder->addMessage('hello');

    $this->withinTelegramRoutes(function () use (&$called): void {
        Telepath::onMessage(function () use (&$called): void {
            $called = true;
        }, 'hello')->middleware(PrivateChatMiddleware::class);
    });

    $this->dispatchTelegramUpdates();

    expect($called)->toBeTrue();
});

test('private exclude chat middleware blocks private message', function (): void {
    $called = false;

    $this->updatesMockBuilder->addMessage('hello');

    $this->withinTelegramRoutes(function () use (&$called): void {
        Telepath::onMessage(function () use (&$called): void {
            $called = true;
        }, 'hello')->middleware(PrivateExcludeChatMiddleware::class);
    });

    $this->dispatchTelegramUpdates();

    expect($called)->toBeFalse();
});

test('group chat middleware blocks private message', function (): void {
    $called = false;

    $this->updatesMockBuilder->addMessage('hello');

    $this->withinTelegramRoutes(function () use (&$called): void {
        Telepath::onMessage(function () use (&$called): void {
            $called = true;
        }, 'hello')->middleware(GroupChatMiddleware::class);
    });

    $this->dispatchTelegramUpdates();

    expect($called)->toBeFalse();
});

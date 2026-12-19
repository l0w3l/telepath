<?php

use Lowel\Telepath\Components\Context\Context;
use Lowel\Telepath\Config\Profile;
use Lowel\Telepath\Exceptions\ChatNotFoundInCurrentContextException;
use Lowel\Telepath\Exceptions\MessageNotFoundInCurrentContextException;
use Lowel\Telepath\Exceptions\UpdateNotFoundInCurrentContextException;
use Lowel\Telepath\Exceptions\UserNotFoundInCurrentContextException;
use Lowel\Telepath\Facades\Extrasense;
use Phptg\BotApi\Type\Update\Update;

test('extrasense profile returns the same cached instance for the same profile name', function (): void {
    $default = Extrasense::profile();

    expect($default)->toBeInstanceOf(Profile::class)
        ->and(Extrasense::profile())->toBe($default)
        ->and(Extrasense::profile('default'))->toBe($default)
        ->and(Extrasense::profile('secondary'))->not()->toBe($default)
        ->and(Extrasense::profile('secondary'))->toBe(Extrasense::profile('secondary'));
});

test('user chat and message calls are memoized within the current update', function (): void {
    $this->updatesMockBuilder->addMessage('memoized');
    $update = $this->updatesMockBuilder->getUpdates()[0];

    $context = app(Context::class);
    $context->onBefore($update);

    $user = $context->user();
    $chat = $context->chat();
    $message = $context->message();

    expect($context->user())->toBe($user)
        ->and($context->chat())->toBe($chat)
        ->and($context->message())->toBe($message)
        ->and($user->id)->toBe($update->message->from->id)
        ->and($chat->id)->toBe($update->message->chat->id)
        ->and($message->text)->toBe('memoized');

    $context->onAfter($update);
});

test('chat and user memoization works for non-message updates', function (): void {
    $this->updatesMockBuilder->addWidgetQuery('payload');
    $update = $this->updatesMockBuilder->getUpdates()[0];

    $context = app(Context::class);
    $context->onBefore($update);

    $user = $context->user();
    $chat = $context->chat();

    expect($context->user())->toBe($user)
        ->and($context->chat())->toBe($chat)
        ->and($user->id)->toBe($update->widgetQuery->from->id)
        ->and($chat->id)->toBe($update->widgetQuery->chat->id)
        ->and(fn () => $context->message())->toThrow(MessageNotFoundInCurrentContextException::class);

    $context->onAfter($update);
});

test('context throws expected exceptions when update has no data', function (): void {
    $update = new Update(updateId: 1);

    $context = app(Context::class);
    $context->onBefore($update);

    expect(fn () => $context->message())->toThrow(MessageNotFoundInCurrentContextException::class)
        ->and(fn () => $context->user())->toThrow(UserNotFoundInCurrentContextException::class)
        ->and(fn () => $context->chat())->toThrow(ChatNotFoundInCurrentContextException::class);

    $context->onAfter($update);

    expect(fn () => $context->update())->toThrow(UpdateNotFoundInCurrentContextException::class)
        ->and(fn () => $context->message())->toThrow(UpdateNotFoundInCurrentContextException::class)
        ->and(fn () => $context->user())->toThrow(UpdateNotFoundInCurrentContextException::class)
        ->and(fn () => $context->chat())->toThrow(UpdateNotFoundInCurrentContextException::class);
});

test('context cache resets when the current update changes', function (): void {
    $this->updatesMockBuilder
        ->addMessage('first')
        ->addMessage('second');

    [$firstUpdate, $secondUpdate] = $this->updatesMockBuilder->getUpdates();

    $context = app(Context::class);
    $context->onBefore($firstUpdate);
    $firstUser = $context->user();

    $context->onBefore($secondUpdate);
    $secondUser = $context->user();

    expect($secondUser->id)->toBe($secondUpdate->message->from->id)
        ->and($secondUser)->not()->toBe($firstUser);

    $context->onAfter($secondUpdate);

    expect(fn () => $context->user())->toThrow(UpdateNotFoundInCurrentContextException::class);
});

test('imaginate uses the dream update and restores the outer update and its cache', function (): void {
    $this->updatesMockBuilder
        ->addMessage('outer')
        ->addMessage('inner');

    [$outerUpdate, $innerUpdate] = $this->updatesMockBuilder->getUpdates();

    $context = app(Context::class);
    $context->onBefore($outerUpdate);

    $outerUser = $context->user();
    $outerMessage = $context->message();
    $outerChat = $context->chat();

    $innerUser = null;
    $innerMessage = null;
    $innerChat = null;

    $context->imaginate($innerUpdate, function () use ($context, &$innerUser, &$innerMessage, &$innerChat): void {
        $innerUser = $context->user();
        $innerMessage = $context->message();
        $innerChat = $context->chat();

        expect($context->user())->toBe($innerUser)
            ->and($context->message())->toBe($innerMessage)
            ->and($context->chat())->toBe($innerChat);
    });

    expect($innerUser->id)->toBe($innerUpdate->message->from->id)
        ->and($innerMessage->text)->toBe('inner')
        ->and($innerChat->id)->toBe($innerUpdate->message->chat->id)
        ->and($context->update())->toBe($outerUpdate)
        ->and($context->user())->toBe($outerUser)
        ->and($context->message())->toBe($outerMessage)
        ->and($context->chat())->toBe($outerChat);

    $context->onAfter($outerUpdate);
});

test('imaginate restores the outer update when the callback throws', function (): void {
    $this->updatesMockBuilder
        ->addMessage('outer')
        ->addMessage('inner');

    [$outerUpdate, $innerUpdate] = $this->updatesMockBuilder->getUpdates();

    $context = app(Context::class);
    $context->onBefore($outerUpdate);

    $outerUser = $context->user();

    expect(fn () => $context->imaginate($innerUpdate, function (): void {
        throw new RuntimeException('imaginate failed');
    }))->toThrow(RuntimeException::class, 'imaginate failed');

    expect($context->update())->toBe($outerUpdate)
        ->and($context->user())->toBe($outerUser);

    $context->onAfter($outerUpdate);
});

test('replicate returns an independent context', function (): void {
    $this->updatesMockBuilder
        ->addMessage('original')
        ->addMessage('replica');

    [$originalUpdate, $replicaUpdate] = $this->updatesMockBuilder->getUpdates();

    $context = app(Context::class);
    $context->onBefore($originalUpdate);

    $originalUser = $context->user();

    $replica = $context->replicate($replicaUpdate);
    $replicaUser = $replica->user();

    expect($replica)->not()->toBe($context)
        ->and($replica->update())->toBe($replicaUpdate)
        ->and($replicaUser->id)->toBe($replicaUpdate->message->from->id)
        ->and($replica->user())->toBe($replicaUser)
        ->and($context->update())->toBe($originalUpdate)
        ->and($context->user())->toBe($originalUser);

    $replica->onAfter($replicaUpdate);

    expect(fn () => $replica->user())->toThrow(UpdateNotFoundInCurrentContextException::class)
        ->and($context->user())->toBe($originalUser);

    $context->onAfter($originalUpdate);
});

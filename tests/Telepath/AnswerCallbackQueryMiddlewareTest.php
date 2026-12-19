<?php

use Illuminate\Support\Facades\Queue;
use Lowel\Telepath\Facades\SpiritBox;
use Lowel\Telepath\Facades\Telepath;
use Lowel\Telepath\Http\Middlewares\Buttons\AnswerCallbackQueryMiddleware;
use Lowel\Telepath\Jobs\AsyncSpiritBoxRequest;
use Phptg\BotApi\MethodInterface;
use Phptg\BotApi\TelegramBotApi;

afterEach(function (): void {
    SpiritBox::clearResolvedInstance(TelegramBotApi::class);
});

test('answer callback query middleware answers synchronously before the handler', function (): void {
    config()->set('telepath.async', false);

    Queue::fake();

    $events = new ArrayObject;

    $api = new class($events)
    {
        public function __construct(private ArrayObject $events) {}

        public function call(MethodInterface $method): true
        {
            $this->events[] = 'answer:'.$method->getApiMethod();

            return true;
        }
    };

    SpiritBox::swap($api);

    $this->updatesMockBuilder->addCallbackQuery('callback:sync');

    $this->withinTelegramRoutes(function () use ($events): void {
        Telepath::onCallbackQuery(function () use ($events): void {
            $events[] = 'handler';
        }, 'callback:sync')->middleware(AnswerCallbackQueryMiddleware::class);
    });

    $this->dispatchTelegramUpdates();

    expect($events->getArrayCopy())->toBe([
        'answer:answerCallbackQuery',
        'handler',
    ]);

    Queue::assertNothingPushed();
});

test('answer callback query middleware queues an async answer job when async is enabled', function (): void {
    config()->set('telepath.async', true);
    config()->set('cache.default', 'array');

    Queue::fake();

    $api = new class
    {
        public int $calls = 0;

        public function call(MethodInterface $method): true
        {
            $this->calls++;

            return true;
        }
    };

    SpiritBox::swap($api);

    $handlerCalled = false;

    $this->updatesMockBuilder->addCallbackQuery('callback:async');
    $expectedUpdateId = $this->updatesMockBuilder->getArray()[0]['update_id'];

    $this->withinTelegramRoutes(function () use (&$handlerCalled): void {
        Telepath::onCallbackQuery(function () use (&$handlerCalled): void {
            $handlerCalled = true;
        }, 'callback:async')->middleware(AnswerCallbackQueryMiddleware::class);
    });

    $this->dispatchTelegramUpdates();

    expect($handlerCalled)->toBeTrue()
        ->and($api->calls)->toBe(0);

    Queue::assertPushed(AsyncSpiritBoxRequest::class, 1);
    Queue::assertPushed(
        AsyncSpiritBoxRequest::class,
        fn (AsyncSpiritBoxRequest $job): bool => $job->methodName === 'answerCallbackQuery'
            && $job->context->updateId === $expectedUpdateId
    );
});

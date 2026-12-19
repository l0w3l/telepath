<?php

use Illuminate\Support\Facades\Log;
use Lowel\Telepath\Facades\SpiritBox;
use Lowel\Telepath\Facades\Telepath;
use Lowel\Telepath\Http\Middlewares\ErrorHandlers\ErrorReportMiddleware;
use Phptg\BotApi\MethodInterface;
use Phptg\BotApi\TelegramBotApi;
use Phptg\BotApi\Type\Chat;
use Phptg\BotApi\Type\Message;

afterEach(function (): void {
    SpiritBox::clearResolvedInstance(TelegramBotApi::class);
});

test('error report middleware sends a single report for a retried failing update and rethrows', function (): void {
    config()->set('telepath.store', 'array');
    config()->set('telepath.profiles.default.chat_id_fallback', 777);

    $api = new class
    {
        public int $sendDocumentCalls = 0;

        public function call(MethodInterface $method): Message
        {
            if ($method->getApiMethod() === 'sendDocument') {
                $this->sendDocumentCalls++;
            }

            return new Message(1, new DateTimeImmutable, new Chat(777, 'private'));
        }
    };

    SpiritBox::swap($api);

    $this->updatesMockBuilder->addMessage('fail');

    $this->withinTelegramRoutes(function (): void {
        Telepath::group(['middleware' => ErrorReportMiddleware::class], function (): void {
            Telepath::onMessage(function (): void {
                throw new RuntimeException('handler failure');
            }, 'fail');
        });
    });

    $update = $this->updatesMockBuilder->getUpdates()[0];

    expect(fn () => $this->dispatchTelegramUpdate($update))->toThrow(RuntimeException::class, 'handler failure');
    expect(fn () => $this->dispatchTelegramUpdate($update))->toThrow(RuntimeException::class, 'handler failure');

    expect($api->sendDocumentCalls)->toBe(1);
});

test('error report middleware logs report sending failure and rethrows the original exception', function (): void {
    config()->set('telepath.store', 'array');
    config()->set('telepath.profiles.default.chat_id_fallback', 777);

    Log::shouldReceive('error')
        ->once()
        ->withArgs(function (string $message, array $context): bool {
            return $message === 'Failed to send Telegram error report'
                && ($context['exception'] ?? null) instanceof RuntimeException
                && $context['exception']->getMessage() === 'report transport failure'
                && ($context['original_exception'] ?? null) instanceof RuntimeException
                && $context['original_exception']->getMessage() === 'handler failure';
        });

    $api = new class
    {
        public function call(MethodInterface $method): Message
        {
            throw new RuntimeException('report transport failure');
        }
    };

    SpiritBox::swap($api);

    $this->updatesMockBuilder->addMessage('fail');

    $this->withinTelegramRoutes(function (): void {
        Telepath::group(['middleware' => ErrorReportMiddleware::class], function (): void {
            Telepath::onMessage(function (): void {
                throw new RuntimeException('handler failure');
            }, 'fail');
        });
    });

    expect(fn () => $this->dispatchTelegramUpdates())->toThrow(RuntimeException::class, 'handler failure');
});

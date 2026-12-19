<?php

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use Lowel\Telepath\Enums\AsyncRequestEnum;
use Lowel\Telepath\Facades\Extrasense;
use Lowel\Telepath\Facades\Resources\AsyncSpiritBoxResource;
use Lowel\Telepath\Facades\SpiritBox;
use Lowel\Telepath\Jobs\AsyncSpiritBoxRequest;
use Phptg\BotApi\FailResult;
use Phptg\BotApi\Method\SendMessage;
use Phptg\BotApi\Method\Update\GetUpdates;
use Phptg\BotApi\TelegramBotApi;
use Phptg\BotApi\Transport\ApiResponse;
use Phptg\BotApi\Type\Chat;
use Phptg\BotApi\Type\Message;
use Phptg\BotApi\Type\Update\Update;

test('async spiritbox job uses the configured cache store for all operations', function (): void {
    config()->set('cache.stores.async_other', ['driver' => 'array']);
    config()->set('cache.stores.async_telepath', ['driver' => 'array']);
    config()->set('cache.default', 'async_other');
    config()->set('telepath.store', 'async_telepath');

    $this->updatesMockBuilder->addMessage('hello');
    $update = $this->updatesMockBuilder->getUpdates()[0];

    $job = AsyncSpiritBoxRequest::create($update, 'sendMessage', ['hello', 42]);

    $key = 'telepath.async.sb.'.$job->uuid;

    expect(Cache::store('async_telepath')->get($key))->toMatchArray([
        'status' => AsyncRequestEnum::PENDING,
        'response' => null,
    ])
        ->and(Cache::store('async_other')->get($key))->toBeNull()
        ->and(Cache::get($key))->toBeNull()
        ->and($job->record()['status'])->toBe(AsyncRequestEnum::PENDING)
        ->and($job->status())->toBe(AsyncRequestEnum::PENDING)
        ->and($job->response())->toBeNull();

    $response = new Message(
        messageId: 1,
        date: new DateTimeImmutable,
        chat: new Chat(id: 42, type: 'private'),
        text: 'sent',
    );

    $fakeApi = new class($response)
    {
        public ?Update $seenUpdate = null;

        public ?object $seenMethod = null;

        public function __construct(private Message $response) {}

        public function call(mixed $method): Message
        {
            $this->seenMethod = is_object($method) ? $method : null;
            $this->seenUpdate = Extrasense::update();

            return $this->response;
        }
    };

    SpiritBox::swap($fakeApi);

    $job->handle();

    SpiritBox::clearResolvedInstance(TelegramBotApi::class);

    expect($fakeApi->seenUpdate)->toBe($update)
        ->and($fakeApi->seenMethod)->toBeInstanceOf(SendMessage::class)
        ->and($job->record())->toMatchArray([
            'status' => AsyncRequestEnum::OK,
            'response' => $response,
        ])
        ->and($job->status())->toBe(AsyncRequestEnum::OK)
        ->and($job->response())->toBe($response)
        ->and(Cache::store('async_telepath')->get($key))->toMatchArray([
            'status' => AsyncRequestEnum::OK,
            'response' => $response,
        ])
        ->and(Cache::store('async_other')->get($key))->toBeNull();

    $job->delete();

    expect($job->record())->toBe([])
        ->and($job->status())->toBe(AsyncRequestEnum::EXPIRED)
        ->and(Cache::store('async_telepath')->get($key))->toBeNull();
});

test('async spiritbox job marks failed telegram result as error', function (): void {
    config()->set('telepath.store', 'array');

    $this->updatesMockBuilder->addMessage('hello');
    $update = $this->updatesMockBuilder->getUpdates()[0];

    $failure = new FailResult(
        new GetUpdates,
        new ApiResponse(200, '{"ok":false}'),
        'Bad Request',
        null,
        400,
    );

    $fakeApi = new class($failure)
    {
        public function __construct(private FailResult $failure) {}

        public function call(mixed $method): FailResult
        {
            return $this->failure;
        }
    };

    SpiritBox::swap($fakeApi);

    $job = AsyncSpiritBoxRequest::create($update, 'sendMessage', ['hello', 42]);

    $job->handle();

    SpiritBox::clearResolvedInstance(TelegramBotApi::class);

    expect($job->status())->toBe(AsyncRequestEnum::ERROR)
        ->and($job->response())->toBe($failure);
});

test('async spiritbox job serializes webhook update as raw json and restores it', function (): void {
    config()->set('telepath.store', 'array');

    $this->updatesMockBuilder->addMessage('hello');
    $json = (string) json_encode($this->updatesMockBuilder->getArray()[0], JSON_UNESCAPED_UNICODE);
    $update = Update::fromJson($json);

    $job = AsyncSpiritBoxRequest::create($update, 'sendMessage', ['hello', 42]);

    $serialized = serialize($job);

    expect($serialized)
        ->not->toContain('Phptg\\BotApi\\Type\\Update\\Update')
        ->not->toContain('rawDecoded')
        ->toContain($json)
        ->and(strlen($serialized))->toBeLessThan(strlen(serialize($update)));

    $restored = unserialize($serialized);

    expect($restored)->toBeInstanceOf(AsyncSpiritBoxRequest::class)
        ->and($restored->context)->toBeInstanceOf(Update::class)
        ->and($restored->context->getRaw())->toBe($json)
        ->and($restored->context->message->text)->toBe('hello')
        ->and((string) $restored->uuid)->toBe((string) $job->uuid);
});

test('async spiritbox job keeps non-raw update object for long polling payloads', function (): void {
    config()->set('telepath.store', 'array');

    $this->updatesMockBuilder->addMessage('polling');
    $webhookUpdate = $this->updatesMockBuilder->getUpdates()[0];
    $pollingUpdate = new Update(
        updateId: $webhookUpdate->updateId,
        message: $webhookUpdate->message,
    );

    expect($pollingUpdate->getRaw())->toBeNull();

    $job = AsyncSpiritBoxRequest::create($pollingUpdate, 'sendMessage', ['hello', 42]);

    $serialized = serialize($job);

    expect($serialized)->toContain('Phptg\\BotApi\\Type\\Update\\Update');

    $restored = unserialize($serialized);

    expect($restored)->toBeInstanceOf(AsyncSpiritBoxRequest::class)
        ->and($restored->context)->toBeInstanceOf(Update::class)
        ->and($restored->context->updateId)->toBe($webhookUpdate->updateId)
        ->and($restored->context->getRaw())->toBeNull()
        ->and($restored->context->message->text)->toBe('polling');
});

test('async spiritbox job uses queue configuration and safe defaults', function (): void {
    config()->set('telepath.store', 'array');

    $this->updatesMockBuilder->addMessage('hello');
    $update = $this->updatesMockBuilder->getUpdates()[0];

    $defaultJob = AsyncSpiritBoxRequest::create($update, 'sendMessage', ['hello', 42]);

    expect($defaultJob->queue)->toBeNull()
        ->and($defaultJob->timeout)->toBe(30)
        ->and($defaultJob->tries)->toBe(3)
        ->and($defaultJob->backoff)->toBe(5);

    config()->set('telepath.async', false);
    config()->set('telepath.async_queue', 'async-jobs');
    config()->set('telepath.async_timeout', 15);
    config()->set('telepath.async_tries', 4);
    config()->set('telepath.async_backoff', 7);

    $job = AsyncSpiritBoxRequest::create($update, 'sendMessage', ['hello', 42]);

    expect($job->queue)->toBe('async-jobs')
        ->and($job->timeout)->toBe(15)
        ->and($job->tries)->toBe(4)
        ->and($job->backoff)->toBe(7);

    $customJob = new AsyncSpiritBoxRequest(
        Str::uuid(),
        $update,
        'sendMessage',
        ['hello', 42],
        timeout: 5,
        tries: 2,
        backoff: 1,
        queue: 'custom',
    );

    expect($customJob->queue)->toBe('custom')
        ->and($customJob->timeout)->toBe(5)
        ->and($customJob->tries)->toBe(2)
        ->and($customJob->backoff)->toBe(1);
});

test('async spiritbox resource polls with adaptive backoff and reads record once', function (): void {
    config()->set('telepath.store', 'array');

    Sleep::fake();

    $this->updatesMockBuilder->addMessage('hello');
    $update = $this->updatesMockBuilder->getUpdates()[0];

    $job = new class(Str::uuid(), $update, 'call', [null]) extends AsyncSpiritBoxRequest
    {
        /**
         * @var list<array<string, mixed>>
         */
        public array $records = [];

        public int $recordCalls = 0;

        public int $statusCalls = 0;

        public int $responseCalls = 0;

        public function record(): array
        {
            $this->recordCalls++;

            return array_shift($this->records) ?? [
                'status' => AsyncRequestEnum::PENDING,
                'response' => null,
            ];
        }

        public function status(): AsyncRequestEnum
        {
            $this->statusCalls++;

            return parent::status();
        }

        public function response(): mixed
        {
            $this->responseCalls++;

            return parent::response();
        }
    };

    $job->records = [
        ['status' => AsyncRequestEnum::PENDING, 'response' => null],
        ['status' => AsyncRequestEnum::PENDING, 'response' => null],
        ['status' => AsyncRequestEnum::PENDING, 'response' => null],
        ['status' => AsyncRequestEnum::OK, 'response' => 'done'],
    ];

    $resource = new AsyncSpiritBoxResource($job);

    expect($resource->wait())->toBe('done')
        ->and($job->recordCalls)->toBe(4)
        ->and($job->statusCalls)->toBe(0)
        ->and($job->responseCalls)->toBe(0);

    Sleep::assertSequence([
        Sleep::for(10)->milliseconds(),
        Sleep::for(20)->milliseconds(),
        Sleep::for(40)->milliseconds(),
    ]);

    $job->records = [
        ['status' => AsyncRequestEnum::ERROR, 'response' => 'late-error'],
    ];

    expect($resource->wait())->toBe('done')
        ->and($job->recordCalls)->toBe(4);
});

test('async spiritbox resource waits until terminal status and throws on timeout', function (): void {
    config()->set('telepath.store', 'array');

    Sleep::fake(false);

    $this->updatesMockBuilder->addMessage('hello');
    $update = $this->updatesMockBuilder->getUpdates()[0];

    $job = new class(Str::uuid(), $update, 'call', [null]) extends AsyncSpiritBoxRequest
    {
        public int $recordCalls = 0;

        public function record(): array
        {
            $this->recordCalls++;

            return ['status' => AsyncRequestEnum::PENDING, 'response' => null];
        }
    };

    $resource = new AsyncSpiritBoxResource($job);

    expect(fn () => $resource->wait(5))
        ->toThrow(RuntimeException::class, 'Async SpiritBox request timed out.');

    expect($job->recordCalls)->toBeGreaterThanOrEqual(1);
});

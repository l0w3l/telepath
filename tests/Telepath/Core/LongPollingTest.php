<?php

use Illuminate\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Sleep;
use Lowel\Telepath\Core\LongPolling\LongPollingRunner;
use Lowel\Telepath\Core\Router\TelegramDispatcher;
use Lowel\Telepath\Exceptions\TelegramException;
use Lowel\Telepath\Facades\Extrasense;
use Lowel\Telepath\Facades\Telepath;
use Phptg\BotApi\TelegramBotApi;
use Phptg\BotApi\Transport\ApiResponse;
use Phptg\BotApi\Transport\TransportInterface;
use Phptg\BotApi\Type\Update\Update;

class LongPollingTestTransport implements TransportInterface
{
    /**
     * @var list<ApiResponse|Throwable>
     */
    public array $queue = [];

    /**
     * @var list<array<string, mixed>>
     */
    public array $getUpdatesQueries = [];

    public int $calls = 0;

    /**
     * @param  list<ApiResponse|Throwable>  $queue
     */
    public function __construct(array $queue = [])
    {
        $this->queue = array_values($queue);
    }

    private function respond(string $url): ApiResponse
    {
        if (str_contains($url, 'getUpdates')) {
            $this->calls++;

            parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
            $this->getUpdatesQueries[] = $query;
        }

        $next = array_shift($this->queue);

        if ($next instanceof Throwable) {
            throw $next;
        }

        if ($next instanceof ApiResponse) {
            return $next;
        }

        return new ApiResponse(200, '{"ok":true,"result":[]}');
    }

    public function get(string $url): ApiResponse
    {
        return $this->respond($url);
    }

    public function longPoll(string $url, int $timeout): ApiResponse
    {
        return $this->respond($url);
    }

    public function post(string $url, string $body, array $headers): ApiResponse
    {
        return new ApiResponse(200, '{"ok":true,"result":true}');
    }

    public function postWithFiles(string $url, array $data, array $files): ApiResponse
    {
        throw new LogicException('Not implemented in test transport.');
    }

    public function downloadFile(string $url): mixed
    {
        throw new LogicException('Not implemented in test transport.');
    }
}

class LongPollingTestCountingCache extends CacheRepository
{
    /**
     * @var list<array{key: mixed, value: mixed}>
     */
    public array $puts = [];

    public function put($key, $value, $ttl = null)
    {
        $this->puts[] = ['key' => $key, 'value' => $value];

        return parent::put($key, $value, $ttl);
    }
}

test('long polling runner dispatches updates and persists offset between restarts', function (): void {
    config()->set('telepath.store', 'array');
    config()->set('telepath.profiles.default.offset', 50);
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 0);
    config()->set('telepath.profiles.default.timeout_after_exception', 0);

    $this->updatesMockBuilder->addMessage('hello');

    $updateId = $this->updatesMockBuilder->getArray()[0]['update_id'];
    $updatesJson = $this->updatesMockBuilder->getJson();

    $hits = [];

    $this->withinTelegramRoutes(function () use (&$hits): void {
        Telepath::onMessage(function (Update $update) use (&$hits): void {
            $hits[] = $update->message->text;
        }, 'hello');
    });

    $profile = Extrasense::profile();

    $transport = new LongPollingTestTransport([
        new ApiResponse(200, '{"ok":true,"result":'.$updatesJson.'}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: $profile,
        cache: Cache::store('array'),
    );

    $runner->run(fn (): bool => $transport->calls > 0);

    expect($hits)->toBe(['hello'])
        ->and($transport->getUpdatesQueries[0]['offset'])->toBe('50');

    $transportAfterRestart = new LongPollingTestTransport;

    $runnerAfterRestart = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transportAfterRestart),
        dispatcher: app(TelegramDispatcher::class),
        profile: $profile,
        cache: Cache::store('array'),
    );

    $runnerAfterRestart->run(fn (): bool => $transportAfterRestart->calls > 0);

    expect($transportAfterRestart->getUpdatesQueries[0]['offset'])->toBe((string) ($updateId + 1));
});

test('long polling runner retries failed polls using profile settings', function (): void {
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 1);
    config()->set('telepath.profiles.default.timeout_after_exception', 2);

    Sleep::fake();

    $transport = new LongPollingTestTransport([
        new RuntimeException('network failure'),
        new ApiResponse(200, '{"ok":true,"result":[]}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: Cache::store('array'),
    );

    $runner->run(fn (): bool => $transport->calls >= 2);

    expect($transport->calls)->toBe(2);
    Sleep::assertSleptTimes(1);
});

test('long polling runner stops retrying after configured attempts', function (): void {
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 0);
    config()->set('telepath.profiles.default.timeout_after_exception', 0);

    $transport = new LongPollingTestTransport([
        new RuntimeException('network failure'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: Cache::store('array'),
    );

    expect(fn () => $runner->run(fn (): bool => false))->toThrow(RuntimeException::class, 'network failure');
});

test('long polling runner treats failed api result as an exception', function (): void {
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 0);
    config()->set('telepath.profiles.default.timeout_after_exception', 0);

    $transport = new LongPollingTestTransport([
        new ApiResponse(200, '{"ok":false,"error_code":409,"description":"Conflict"}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: Cache::store('array'),
    );

    expect(fn () => $runner->run(fn (): bool => false))->toThrow(TelegramException::class);
});

test('long polling runner retries failed update handlers', function (): void {
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 1);
    config()->set('telepath.profiles.default.timeout_after_exception', 0);

    $this->updatesMockBuilder->addMessage('hello');

    $attempts = 0;

    $this->withinTelegramRoutes(function () use (&$attempts): void {
        Telepath::onMessage(function () use (&$attempts): void {
            $attempts++;

            if ($attempts === 1) {
                throw new RuntimeException('handler failure');
            }
        }, 'hello');
    });

    $transport = new LongPollingTestTransport([
        new ApiResponse(200, '{"ok":true,"result":'.$this->updatesMockBuilder->getJson().'}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: Cache::store('array'),
    );

    $runner->run(function () use ($transport, &$attempts): bool {
        return $transport->calls > 0 && $attempts >= 2;
    });

    expect($attempts)->toBe(2);
});

test('long polling runner persists offset once per update batch', function (): void {
    config()->set('telepath.profiles.default.offset', 100);
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 0);
    config()->set('telepath.profiles.default.timeout_after_exception', 0);

    $this->updatesMockBuilder->addMessage('first')->addMessage('second');

    $updatesArray = $this->updatesMockBuilder->getArray();
    $updatesJson = $this->updatesMockBuilder->getJson();

    $hits = [];

    $this->withinTelegramRoutes(function () use (&$hits): void {
        Telepath::onMessage(function (Update $update) use (&$hits): void {
            $hits[] = $update->message->text;
        }, 'first');

        Telepath::onMessage(function (Update $update) use (&$hits): void {
            $hits[] = $update->message->text;
        }, 'second');
    });

    $cache = new LongPollingTestCountingCache(Cache::store('array')->getStore());

    $transport = new LongPollingTestTransport([
        new ApiResponse(200, '{"ok":true,"result":'.$updatesJson.'}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: $cache,
    );

    $runner->run(fn (): bool => $transport->calls > 0);

    $offsetPuts = array_values(array_filter(
        $cache->puts,
        fn (array $put): bool => str_starts_with((string) $put['key'], 'telepath.offset.'),
    ));

    expect($hits)->toBe(['first', 'second'])
        ->and($offsetPuts)->toHaveCount(1)
        ->and($offsetPuts[0]['value'])->toBe($updatesArray[count($updatesArray) - 1]['update_id'] + 1);
});

test('long polling runner uses telegram retry_after as retry delay base', function (): void {
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 1);
    config()->set('telepath.profiles.default.timeout_after_exception', 5);

    Sleep::fake();

    $transport = new LongPollingTestTransport([
        new ApiResponse(200, '{"ok":false,"error_code":429,"description":"Too Many Requests","parameters":{"retry_after":3}}'),
        new ApiResponse(200, '{"ok":true,"result":[]}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: Cache::store('array'),
    );

    $runner->run(fn (): bool => $transport->calls >= 2);

    expect($transport->calls)->toBe(2);

    Sleep::assertSequence([Sleep::for(3)->seconds()]);
});

test('long polling runner uses capped exponential backoff for failed polls', function (): void {
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 2);
    config()->set('telepath.profiles.default.timeout_after_exception', 40);

    Sleep::fake();

    $transport = new LongPollingTestTransport([
        new RuntimeException('first failure'),
        new RuntimeException('second failure'),
        new ApiResponse(200, '{"ok":true,"result":[]}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: Cache::store('array'),
    );

    $runner->run(fn (): bool => $transport->calls >= 3);

    expect($transport->calls)->toBe(3);

    Sleep::assertSequence([
        Sleep::for(40)->seconds(),
        Sleep::for(60)->seconds(),
    ]);
});

test('long polling runner stops retrying and sleeping when shouldStop becomes true', function (): void {
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 3);
    config()->set('telepath.profiles.default.timeout_after_exception', 2);

    Sleep::fake();

    $stop = false;

    Sleep::whenFakingSleep(function () use (&$stop): void {
        $stop = true;
    });

    $transport = new LongPollingTestTransport([
        new RuntimeException('network failure'),
        new ApiResponse(200, '{"ok":true,"result":[]}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: Cache::store('array'),
    );

    $runner->run(function () use (&$stop): bool {
        return $stop;
    });

    expect($transport->calls)->toBe(1);

    Sleep::assertSleptTimes(1);
});

test('long polling runner does not retry failed update handler when stopping', function (): void {
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 3);
    config()->set('telepath.profiles.default.timeout_after_exception', 1);

    Sleep::fake();

    $stop = false;

    Sleep::whenFakingSleep(function () use (&$stop): void {
        $stop = true;
    });

    $this->updatesMockBuilder->addMessage('hello');

    $attempts = 0;

    $this->withinTelegramRoutes(function () use (&$attempts): void {
        Telepath::onMessage(function () use (&$attempts): void {
            $attempts++;

            throw new RuntimeException('handler failure');
        }, 'hello');
    });

    $transport = new LongPollingTestTransport([
        new ApiResponse(200, '{"ok":true,"result":'.$this->updatesMockBuilder->getJson().'}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: Cache::store('array'),
    );

    $runner->run(function () use (&$stop): bool {
        return $stop;
    });

    expect($attempts)->toBe(1)
        ->and($transport->calls)->toBe(1);

    Sleep::assertSleptTimes(1);
});

test('long polling runner pauses briefly on empty response when timeout is zero', function (): void {
    config()->set('telepath.profiles.default.timeout', 0);
    config()->set('telepath.profiles.default.repeat_after_exception', 0);
    config()->set('telepath.profiles.default.timeout_after_exception', 0);

    Sleep::fake();

    $transport = new LongPollingTestTransport([
        new ApiResponse(200, '{"ok":true,"result":[]}'),
        new ApiResponse(200, '{"ok":true,"result":[]}'),
    ]);

    $runner = new LongPollingRunner(
        api: new TelegramBotApi(token: 'TEST_BOT', transport: $transport),
        dispatcher: app(TelegramDispatcher::class),
        profile: Extrasense::profile(),
        cache: Cache::store('array'),
    );

    $runner->run(fn (): bool => $transport->calls >= 2);

    expect($transport->calls)->toBe(2);

    Sleep::assertSequence([Sleep::for(100)->milliseconds()]);
});

<?php

declare(strict_types=1);

namespace Lowel\Telepath\Core\LongPolling;

use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Sleep;
use Lowel\Telepath\Config\Profile;
use Lowel\Telepath\Core\Router\TelegramDispatcher;
use Lowel\Telepath\Exceptions\TelegramException;
use Phptg\BotApi\FailResult;
use Phptg\BotApi\TelegramBotApi;
use Phptg\BotApi\Type\Update\Update;
use Throwable;

final readonly class LongPollingRunner
{
    private const IDLE_SLEEP_MS = 100;

    private const MAX_RETRY_DELAY_SECONDS = 60;

    private string $offsetCacheKey;

    public function __construct(
        private TelegramBotApi $api,
        private TelegramDispatcher $dispatcher,
        private Profile $profile,
        private CacheRepository $cache,
    ) {
        $this->offsetCacheKey = $this->buildOffsetCacheKey();
    }

    /**
     * @param  callable(): bool  $shouldStop
     */
    public function run(callable $shouldStop): void
    {
        $offset = $this->loadOffset();
        $failedPolls = 0;

        while (! $shouldStop()) {
            try {
                $updates = $this->api->getUpdates(
                    $offset,
                    $this->profile->limit,
                    $this->profile->timeout,
                    $this->profile->allowedUpdates,
                );

                if ($updates instanceof FailResult) {
                    throw new TelegramException($updates);
                }

                $failedPolls = 0;

                $hasUpdates = false;

                foreach ($updates as $update) {
                    $this->dispatchWithRetries($update, $shouldStop);

                    $offset = $update->updateId + 1;
                    $hasUpdates = true;
                }

                // Persist once per batch. A crash mid-batch may replay already handled
                // updates, which is acceptable under at-least-once delivery.
                if ($hasUpdates) {
                    $this->cache->put($this->offsetCacheKey, $offset);
                }

                if ($updates === [] && (int) $this->profile->timeout <= 0) {
                    $this->pauseWhenIdle($shouldStop);
                }
            } catch (Throwable $exception) {
                $failedPolls++;

                Log::error('Failed to retrieve updates', ['exception' => $exception]);

                if ($failedPolls > $this->maxRetries()) {
                    throw $exception;
                }

                if ($shouldStop()) {
                    return;
                }

                $this->sleepAfterException($failedPolls, $exception, $shouldStop);

                if ($shouldStop()) {
                    return;
                }
            }
        }
    }

    /**
     * @param  callable(): bool  $shouldStop
     */
    private function dispatchWithRetries(Update $update, callable $shouldStop): void
    {
        $attempt = 0;

        while (true) {
            try {
                $this->dispatcher->dispatch($update);

                return;
            } catch (Throwable $exception) {
                if ($attempt >= $this->maxRetries()) {
                    Log::error('Failed to dispatch Telegram update', [
                        'update_id' => $update->updateId,
                        'exception' => $exception,
                    ]);

                    return;
                }

                if ($shouldStop()) {
                    return;
                }

                $attempt++;

                Log::warning('Failed to dispatch Telegram update, retrying', [
                    'update_id' => $update->updateId,
                    'attempt' => $attempt,
                    'exception' => $exception,
                ]);

                $this->sleepAfterException($attempt, $exception, $shouldStop);

                if ($shouldStop()) {
                    return;
                }
            }
        }
    }

    /**
     * @param  callable(): bool  $shouldStop
     */
    private function pauseWhenIdle(callable $shouldStop): void
    {
        if ($shouldStop()) {
            return;
        }

        Sleep::for(self::IDLE_SLEEP_MS)->milliseconds();
    }

    private function loadOffset(): int
    {
        $offset = $this->cache->get($this->offsetCacheKey);

        if (is_int($offset)) {
            return $offset;
        }

        if (is_numeric($offset)) {
            return (int) $offset;
        }

        return (int) $this->profile->offset;
    }

    private function buildOffsetCacheKey(): string
    {
        $tokenHash = substr(hash('sha256', (string) $this->profile->token), 0, 12);

        return sprintf('telepath.offset.%s.%s', $this->profile->profileName, $tokenHash);
    }

    private function maxRetries(): int
    {
        return max(0, (int) $this->profile->repeatAfterException);
    }

    /**
     * @param  callable(): bool  $shouldStop
     */
    private function sleepAfterException(int $attempt, ?Throwable $exception, callable $shouldStop): void
    {
        $delay = $this->retryDelaySeconds($attempt, $this->retryAfterSeconds($exception));

        if ($delay <= 0 || $shouldStop()) {
            return;
        }

        Sleep::for($delay)->seconds();
    }

    private function retryDelaySeconds(int $attempt, ?int $retryAfter): int
    {
        $base = $retryAfter ?? max(0, (int) $this->profile->timeoutAfterException);

        if ($base <= 0) {
            return 0;
        }

        $base = min($base, self::MAX_RETRY_DELAY_SECONDS);
        $multiplier = 2 ** min(max(0, $attempt - 1), 10);

        return (int) min(self::MAX_RETRY_DELAY_SECONDS, $base * $multiplier);
    }

    private function retryAfterSeconds(?Throwable $exception): ?int
    {
        if (! ($exception instanceof TelegramException) || ! ($exception->failResult instanceof FailResult)) {
            return null;
        }

        $retryAfter = $exception->failResult->parameters?->retryAfter;

        return $retryAfter !== null && $retryAfter > 0 ? $retryAfter : null;
    }
}

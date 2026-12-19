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
    public function __construct(
        private TelegramBotApi $api,
        private TelegramDispatcher $dispatcher,
        private Profile $profile,
        private CacheRepository $cache,
    ) {}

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

                foreach ($updates as $update) {
                    $this->dispatchWithRetries($update);

                    $offset = $update->updateId + 1;
                    $this->cache->put($this->offsetCacheKey(), $offset);
                }
            } catch (Throwable $exception) {
                $failedPolls++;

                Log::error('Failed to retrieve updates', ['exception' => $exception]);

                if ($failedPolls > $this->maxRetries()) {
                    throw $exception;
                }

                $this->sleepAfterException();
            }
        }
    }

    private function dispatchWithRetries(Update $update): void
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

                $attempt++;

                Log::warning('Failed to dispatch Telegram update, retrying', [
                    'update_id' => $update->updateId,
                    'attempt' => $attempt,
                    'exception' => $exception,
                ]);

                $this->sleepAfterException();
            }
        }
    }

    private function loadOffset(): int
    {
        $offset = $this->cache->get($this->offsetCacheKey());

        if (is_int($offset)) {
            return $offset;
        }

        if (is_numeric($offset)) {
            return (int) $offset;
        }

        return (int) $this->profile->offset;
    }

    private function offsetCacheKey(): string
    {
        $tokenHash = substr(hash('sha256', (string) $this->profile->token), 0, 12);

        return sprintf('telepath.offset.%s.%s', $this->profile->profileName, $tokenHash);
    }

    private function maxRetries(): int
    {
        return max(0, (int) $this->profile->repeatAfterException);
    }

    private function sleepAfterException(): void
    {
        $seconds = max(0, (int) $this->profile->timeoutAfterException);

        if ($seconds > 0) {
            Sleep::for($seconds)->seconds();
        }
    }
}

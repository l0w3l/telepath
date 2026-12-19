<?php

declare(strict_types=1);

namespace Lowel\Telepath\Facades\Resources;

use Illuminate\Support\Sleep;
use Lowel\Telepath\Enums\AsyncRequestEnum;
use Lowel\Telepath\Jobs\AsyncSpiritBoxRequest;
use RuntimeException;

/**
 * @template T
 */
final class AsyncSpiritBoxResource
{
    const SLEEP_MS = 100;

    const INITIAL_SLEEP_MS = 10;

    const MAX_SLEEP_MS = 200;

    const DEFAULT_TIMEOUT_MS = 5000;

    private mixed $response = null;

    private bool $resolved = false;

    public function __construct(public AsyncSpiritBoxRequest $spiritBoxRequestJob) {}

    /**
     * @return T
     */
    public function wait(int $timeoutMs = self::DEFAULT_TIMEOUT_MS): mixed
    {
        if ($this->resolved) {
            return $this->response;
        }

        $deadline = microtime(true) + ($timeoutMs / 1000);
        $intervalMs = self::INITIAL_SLEEP_MS;

        while (true) {
            $record = $this->spiritBoxRequestJob->record();
            $status = $record['status'] ?? AsyncRequestEnum::EXPIRED;

            if (is_string($status)) {
                $status = AsyncRequestEnum::tryFrom($status) ?? AsyncRequestEnum::EXPIRED;
            }

            if ($status !== AsyncRequestEnum::PENDING) {
                $this->response = $record['response'] ?? null;
                $this->resolved = true;

                return $this->response;
            }

            $remainingMs = ($deadline - microtime(true)) * 1000;

            if ($remainingMs <= 0) {
                throw new RuntimeException('Async SpiritBox request timed out.');
            }

            Sleep::for(min($intervalMs, $remainingMs))->milliseconds();

            $intervalMs = min(self::MAX_SLEEP_MS, $intervalMs * 2);
        }
    }
}

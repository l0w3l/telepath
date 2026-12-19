<?php

declare(strict_types=1);

namespace Lowel\Telepath\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Cache\Repository as CacheRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Lowel\Telepath\Enums\AsyncRequestEnum;
use Lowel\Telepath\Facades\Extrasense;
use Lowel\Telepath\Facades\SpiritBox;
use Phptg\BotApi\FailResult;
use Phptg\BotApi\Type\Update\Update;
use Ramsey\Uuid\UuidInterface;

class AsyncSpiritBoxRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    private const RECORD_TTL_SECONDS = 3600;

    public int $timeout = 30;

    public int $tries = 3;

    public int $backoff = 5;

    public function __construct(
        public UuidInterface $uuid,
        public Update $context,
        public string $methodName,
        public array $args,
        ?int $timeout = null,
        ?int $tries = null,
        ?int $backoff = null,
        ?string $queue = null,
    ) {
        $this->timeout = max(1, $timeout ?? (int) config('telepath.async_timeout', 30));
        $this->tries = max(1, $tries ?? (int) config('telepath.async_tries', 3));
        $this->backoff = max(0, $backoff ?? (int) config('telepath.async_backoff', 5));

        $configuredQueue = $queue ?? config('telepath.async_queue');

        if (is_string($configuredQueue) && trim($configuredQueue) !== '') {
            $this->onQueue(trim($configuredQueue));
        }

        $this->initRecord();
    }

    /**
     * @return array<string, mixed>
     */
    public function __serialize(): array
    {
        $data = get_object_vars($this);
        $rawContext = $this->rawContext();

        // Webhook updates keep their raw JSON, so avoid serializing the whole
        // object graph (and rawDecoded copy) into the queue payload.
        if ($rawContext !== null) {
            $data['context'] = $rawContext;
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function __unserialize(array $data): void
    {
        if (isset($data['context']) && is_string($data['context'])) {
            $data['context'] = Update::fromJson($data['context']);
        }

        $data += [
            'timeout' => 30,
            'tries' => 3,
            'backoff' => 5,
        ];

        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->{$key} = $value;
            }
        }
    }

    public function handle(): void
    {
        Extrasense::imaginate($this->context, function () {
            $result = forward_static_call_array([SpiritBox::class, $this->methodName], $this->args);

            $this->set($result);
        });
    }

    public static function create(Update $update, string $methodName, array $args): self
    {
        return new self(Str::uuid(), $update, $methodName, $args);
    }

    /**
     * @return array<string, mixed>
     */
    public function record(): array
    {
        $record = $this->cache()->get($this->key(), []);

        return is_array($record) ? $record : [];
    }

    public function status(): AsyncRequestEnum
    {
        $status = $this->record()['status'] ?? null;

        if ($status instanceof AsyncRequestEnum) {
            return $status;
        }

        if (is_string($status)) {
            return AsyncRequestEnum::tryFrom($status) ?? AsyncRequestEnum::EXPIRED;
        }

        return AsyncRequestEnum::EXPIRED;
    }

    public function response(): mixed
    {
        return $this->record()['response'] ?? null;
    }

    public function delete(): void
    {
        $this->cache()->delete($this->key());
    }

    private function initRecord(): void
    {
        $this->cache()->set($this->key(), [
            'status' => AsyncRequestEnum::PENDING,
            'response' => null,
        ], self::RECORD_TTL_SECONDS);
    }

    private function set(mixed $response): void
    {
        $this->cache()->set($this->key(), [
            'status' => $response instanceof FailResult ? AsyncRequestEnum::ERROR : AsyncRequestEnum::OK,
            'response' => $response,
        ], self::RECORD_TTL_SECONDS);
    }

    private function key(): string
    {
        return 'telepath.async.sb.'.$this->uuid;
    }

    private function cache(): CacheRepository
    {
        return Cache::store(config('telepath.store'));
    }

    private function rawContext(): ?string
    {
        $raw = $this->context->getRaw();

        return is_string($raw) ? $raw : null;
    }
}

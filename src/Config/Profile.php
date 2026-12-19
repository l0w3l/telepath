<?php

declare(strict_types=1);

namespace Lowel\Telepath\Config;

use Illuminate\Support\Str;
use Lowel\Telepath\Enums\ParseModeEnum;
use Lowel\Telepath\Enums\UpdateTypeEnum;

/**
 * @property string $token
 * @property string $username
 * @property int $offset
 * @property int $limit
 * @property int $timeout
 * @property string[] $allowedUpdates
 * @property string $parseMode
 * @property int[] $whitelist
 * @property int[] $blacklist
 * @property int|null $chatIdFallback
 * @property int $repeatAfterException
 * @property int $timeoutAfterException
 */
final class Profile
{
    private array $cache = [];

    public function __construct(
        public readonly string $profileName
    ) {}

    public function __get(string $name)
    {
        if (array_key_exists($name, $this->cache)) {
            return $this->cache[$name];
        }

        $snakeName = Str::snake($name);
        $value = config("telepath.profiles.{$this->profileName}.{$snakeName}");

        return $this->cache[$name] = match ($snakeName) {
            'allowed_updates' => UpdateTypeEnum::toArray(explode(',', $value)),
            'whitelist', 'blacklist' => $this->parseIntList($value),
            'parse_mode' => ParseModeEnum::from($value)->value,
            default => $value,
        };
    }

    /**
     * @return int[]
     */
    private function parseIntList(mixed $value): array
    {
        return array_map(
            static fn (string $x) => (int) $x,
            array_filter(array_map('trim', explode(',', (string) $value)), static fn (string $x) => $x !== '')
        );
    }
}

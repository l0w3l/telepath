<?php

declare(strict_types=1);

namespace Lowel\Telepath\Core\Router\Keyboard\Buttons\Reply;

use Illuminate\Routing\Route;
use Lowel\Telepath\Core\Router\Keyboard\Buttons\AbstractButton;
use Lowel\Telepath\Core\Router\Keyboard\Buttons\ButtonInterface;
use Lowel\Telepath\Core\Router\TelegramRouterInterface;
use Lowel\Telepath\Helpers\Invoker;
use Phptg\BotApi\Type\KeyboardButton;

abstract class AbstractReplyButton extends AbstractButton implements ButtonInterface
{
    /**
     * @var array<class-string, array{exists: bool, pattern: ?string}>
     */
    private static array $patternCache = [];

    public function toButton(): KeyboardButton
    {
        return new KeyboardButton(
            text: $this->getText(),
            iconCustomEmojiId: $this->getIconCustomEmojiId(),
            style: $this->getStyle()
        );
    }

    public function resolve(TelegramRouterInterface $telegramRouter): Route
    {
        $pattern = $this->resolvePattern();

        return $telegramRouter->onMessage([static::class, 'handle'], $pattern);
    }

    private function resolvePattern(): ?string
    {
        $class = static::class;

        if (! array_key_exists($class, self::$patternCache)) {
            try {
                $ref = new \ReflectionMethod($class, 'pattern');

                /** @var ?string $pattern */
                $pattern = $ref->invoke(null);

                self::$patternCache[$class] = [
                    'exists' => true,
                    'pattern' => $pattern,
                ];
            } catch (\ReflectionException) {
                self::$patternCache[$class] = [
                    'exists' => false,
                    'pattern' => null,
                ];
            }
        }

        $cached = self::$patternCache[$class];

        return $cached['exists'] ? $cached['pattern'] : $this->getText();
    }

    public static function trigger(): void
    {
        Invoker::call([static::make(), 'handle']);
    }
}

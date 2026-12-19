<?php

declare(strict_types=1);

namespace Lowel\Telepath\Core\Router\Keyboard\Buttons\Inline;

use Illuminate\Routing\Route;
use Lowel\Telepath\Core\Router\TelegramRouterInterface;
use Lowel\Telepath\Facades\Extrasense;
use Lowel\Telepath\Helpers\Hasher;
use Lowel\Telepath\Helpers\Invoker;
use Lowel\Telepath\Http\Middlewares\Buttons\AnswerCallbackQueryMiddleware;
use Phptg\BotApi\Type\InlineKeyboardButton;
use Phptg\BotApi\Type\KeyboardButton;

abstract class AbstractCallbackButton extends AbstractInlineButton
{
    /**
     * @var array<class-string, string>
     */
    private static array $callbackDataIds = [];

    protected string $callbackData = '';

    protected string $pattern = '.*';

    protected bool $pay = false;

    public function resolveCallbackData(): string
    {
        $data = Extrasense::update()->callbackQuery->data ?? '';
        $prefix = static::getCallbackDataId();

        return str_starts_with($data, $prefix) ? substr($data, strlen($prefix)) : $data;
    }

    public static function getCallbackDataId(): string
    {
        return self::$callbackDataIds[static::class] ??= Hasher::shortHash(static::class).':';
    }

    public function getCallbackData(): string
    {
        return $this->callbackData;
    }

    public function setCallbackData(string $callbackData): static
    {
        $this->callbackData = $callbackData;

        return $this;
    }

    public function getPattern(): string
    {
        return $this->pattern;
    }

    public function setPattern(string $pattern): static
    {
        $this->pattern = $pattern;

        return $this;
    }

    public function getPay(): bool
    {
        return $this->pay;
    }

    public function setPay(): static
    {
        $this->pay = true;

        return $this;
    }

    public function toButton(): InlineKeyboardButton|KeyboardButton
    {
        return new InlineKeyboardButton(
            text: $this->getText(),
            callbackData: $this->getCallbackDataId().$this->getCallbackData(),
            pay: $this->getPay(),
            iconCustomEmojiId: $this->getIconCustomEmojiId(),
            style: $this->getStyle(),
            disabled: $this->disabledButton(),
        );
    }

    public function resolve(TelegramRouterInterface $telegramRouter): Route
    {
        $pattern = '^'.$this->getCallbackDataId().$this->getPattern().'$';

        return $telegramRouter->onCallbackQuery([static::class, 'handle'], $pattern)
            ->middleware(AnswerCallbackQueryMiddleware::class);
    }

    public static function trigger(): void
    {
        Invoker::call([static::make(), 'handle']);
    }
}

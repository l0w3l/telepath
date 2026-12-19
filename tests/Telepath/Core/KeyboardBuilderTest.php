<?php

use Lowel\Telepath\Components\Context\Context;
use Lowel\Telepath\Core\Router\Keyboard\Buttons\Inline\AbstractCallbackButton;
use Lowel\Telepath\Core\Router\Keyboard\Buttons\Inline\AbstractCopyButton;
use Lowel\Telepath\Core\Router\Keyboard\Buttons\Inline\AbstractInlineButton;
use Lowel\Telepath\Core\Router\Keyboard\Buttons\Reply\AbstractReplyButton;
use Lowel\Telepath\Core\Router\Keyboard\InlineKeyboardBuilder;
use Lowel\Telepath\Facades\Telepath;
use Lowel\Telepath\Helpers\Hasher;
use Phptg\BotApi\Type\InlineKeyboardButton;
use Phptg\BotApi\Type\KeyboardButton;

class KeyboardBuilderTestButton extends AbstractInlineButton
{
    public function __construct(string $text)
    {
        $this->text = $text;
    }

    public function toButton(): InlineKeyboardButton|KeyboardButton
    {
        return new InlineKeyboardButton(text: $this->getText());
    }
}

class KeyboardBuilderTestCallbackButton extends AbstractCallbackButton
{
    public function handle(): void {}
}

class KeyboardBuilderTestPatternReplyButton extends AbstractReplyButton
{
    public static int $patternCalls = 0;

    protected string $text = 'fallback';

    public static function pattern(): string
    {
        self::$patternCalls++;

        return 'custom-pattern';
    }

    public function handle(): void {}
}

class KeyboardBuilderTestNullPatternReplyButton extends AbstractReplyButton
{
    public static int $patternCalls = 0;

    protected string $text = 'fallback';

    public static function pattern(): ?string
    {
        self::$patternCalls++;

        return null;
    }

    public function handle(): void {}
}

class KeyboardBuilderTestTextReplyButton extends AbstractReplyButton
{
    protected string $text = 'text-pattern';

    public function handle(): void {}
}

test('keyboard builder creates separate rows without empty entries', function (): void {
    $builder = InlineKeyboardBuilder::create();
    $builder->row(new KeyboardBuilderTestButton('a'), new KeyboardBuilderTestButton('b'));
    $builder->row(new KeyboardBuilderTestButton('c'));

    expect($builder->toArray())->toHaveCount(2)
        ->and($builder->toArray()[0])->toHaveCount(2)
        ->and($builder->toArray()[1])->toHaveCount(1);

    $markup = $builder->build()->toRequestArray();
    expect($markup['inline_keyboard'])->toHaveCount(2)
        ->and($markup['inline_keyboard'][0][0])->toHaveKey('text', 'a')
        ->and($markup['inline_keyboard'][1][0])->toHaveKey('text', 'c');
});

test('keyboard builder appends eachRow and eachColumn entries', function (): void {
    $builder = InlineKeyboardBuilder::create();

    $builder->eachRow([1, 2], fn (int $i) => new KeyboardBuilderTestButton('row-'.$i));
    $builder->eachColumn([1, 2], fn (int $i) => new KeyboardBuilderTestButton('col-'.$i));

    expect($builder->toArray())->toHaveCount(4)
        ->and($builder->toArray()[0])->toHaveCount(1)
        ->and($builder->toArray()[3])->toHaveCount(1);
});

test('keyboard builder column appends more than one hundred buttons in order', function (): void {
    $builder = InlineKeyboardBuilder::create();
    $buttons = array_map(
        fn (int $i): KeyboardBuilderTestButton => new KeyboardBuilderTestButton('button-'.$i),
        range(1, 150)
    );

    $builder->column(...$buttons);

    $rows = $builder->toArray();
    $texts = array_map(fn (array $row): string => $row[0]->getText(), $rows);

    expect($rows)->toHaveCount(150)
        ->and($texts)->toBe(array_map(fn (int $i): string => 'button-'.$i, range(1, 150)));

    $markup = $builder->build()->toRequestArray();
    expect($markup['inline_keyboard'])->toHaveCount(150)
        ->and($markup['inline_keyboard'][0][0]['text'])->toBe('button-1')
        ->and($markup['inline_keyboard'][149][0]['text'])->toBe('button-150');
});

test('keyboard builder column skips null buttons', function (): void {
    $builder = InlineKeyboardBuilder::create();
    $builder->column(
        new KeyboardBuilderTestButton('first'),
        null,
        new KeyboardBuilderTestButton('second'),
    );

    expect($builder->toArray())->toHaveCount(2)
        ->and($builder->toArray()[0][0]->getText())->toBe('first')
        ->and($builder->toArray()[1][0]->getText())->toBe('second');
});

test('copy button uses label text and copy text separately', function (): void {
    $button = new class extends AbstractCopyButton
    {
        public function handle(): void {}
    };

    $button->setText('Copy label')->setCopyText('Copied value');

    $payload = $button->toButton()->toRequestArray();

    expect($payload['text'])->toBe('Copy label')
        ->and($payload['copy_text'])->toBe(['text' => 'Copied value']);
});

test('callback button callback data id matches the short hash of its class', function (): void {
    expect(KeyboardBuilderTestCallbackButton::getCallbackDataId())
        ->toBe(Hasher::shortHash(KeyboardBuilderTestCallbackButton::class).':');
});

test('callback button resolves callback data removing the prefix only from the start', function (): void {
    $prefix = KeyboardBuilderTestCallbackButton::getCallbackDataId();
    $context = app(Context::class);

    $this->updatesMockBuilder->addCallbackQuery($prefix.'payload:'.$prefix);
    $update = $this->updatesMockBuilder->getUpdates()[0];
    $context->onBefore($update);

    try {
        $button = new KeyboardBuilderTestCallbackButton;

        expect($button->resolveCallbackData())->toBe('payload:'.$prefix);
    } finally {
        $context->onAfter($update);
    }

    $this->updatesMockBuilder->addCallbackQuery('plain:'.$prefix);
    $plainUpdate = $this->updatesMockBuilder->getUpdates()[1];
    $context->onBefore($plainUpdate);

    try {
        $button = new KeyboardBuilderTestCallbackButton;

        expect($button->resolveCallbackData())->toBe('plain:'.$prefix);
    } finally {
        $context->onAfter($plainUpdate);
    }
});

test('reply button caches the static pattern method result per class', function (): void {
    KeyboardBuilderTestPatternReplyButton::$patternCalls = 0;

    $this->withinTelegramRoutes(function (): void {
        $first = Telepath::button(KeyboardBuilderTestPatternReplyButton::class);
        $second = Telepath::button(KeyboardBuilderTestPatternReplyButton::class);

        expect($first->wheres['payload'] ?? null)->toBe('custom-pattern')
            ->and($second->wheres['payload'] ?? null)->toBe('custom-pattern');
    });

    expect(KeyboardBuilderTestPatternReplyButton::$patternCalls)->toBe(1);
});

test('reply button preserves a null static pattern result', function (): void {
    KeyboardBuilderTestNullPatternReplyButton::$patternCalls = 0;

    $this->withinTelegramRoutes(function (): void {
        $route = Telepath::button(KeyboardBuilderTestNullPatternReplyButton::class);

        expect($route->wheres)->toHaveKey('any', '.*')
            ->not->toHaveKey('payload');
    });

    expect(KeyboardBuilderTestNullPatternReplyButton::$patternCalls)->toBe(1);
});

test('reply button without a static pattern falls back to its text', function (): void {
    $this->withinTelegramRoutes(function (): void {
        $route = Telepath::button(KeyboardBuilderTestTextReplyButton::class);

        expect($route->wheres['payload'] ?? null)->toBe('text-pattern');
    });
});

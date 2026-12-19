<?php

use Lowel\Telepath\Core\Router\Keyboard\Buttons\Inline\AbstractCopyButton;
use Lowel\Telepath\Core\Router\Keyboard\Buttons\Inline\AbstractInlineButton;
use Lowel\Telepath\Core\Router\Keyboard\InlineKeyboardBuilder;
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

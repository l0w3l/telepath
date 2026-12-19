<?php

use Lowel\Telepath\Core\Router\Keyboard\Buttons\Inline\AbstractCallbackButton;
use Lowel\Telepath\Core\Router\Keyboard\InlineKeyboardBuilder;
use Lowel\Telepath\Core\Router\Keyboard\ReplyKeyboardBuilder;
use Lowel\Telepath\Facades\SpiritBox;
use Phptg\BotApi\MethodInterface;
use Phptg\BotApi\TelegramBotApi;
use Phptg\BotApi\Type\Chat;
use Phptg\BotApi\Type\EphemeralMessageParameters;
use Phptg\BotApi\Type\InputPollOption;
use Phptg\BotApi\Type\InputRichMessage;
use Phptg\BotApi\Type\Message;
use Phptg\BotApi\Type\ReplyParameters;

beforeEach(function (): void {
    $this->api = new class
    {
        public ?MethodInterface $method = null;

        public function call(MethodInterface $method): Message|true
        {
            $this->method = $method;

            if (in_array($method->getApiMethod(), [
                'answerWidgetQuery',
                'deleteBusinessAccountGift',
                'editMessageWidgetData',
                'editSharedWidgetData',
                'sendMessageDraft',
                'sendRichMessageDraft',
                'setMySettings',
            ], true)) {
                return true;
            }

            return new Message(1, new DateTimeImmutable, new Chat(123, 'private'));
        }
    };

    SpiritBox::swap($this->api);
});

afterEach(function (): void {
    SpiritBox::clearResolvedInstance(TelegramBotApi::class);
});

test('poll wrapper preserves old option and accepts new poll settings', function (): void {
    SpiritBox::sendPoll('Question', [new InputPollOption('Yes')], chatId: 123, correctOptionId: 0, membersOnly: true);

    expect($this->api->method->getData())
        ->toHaveKey('correct_option_ids', [0])
        ->toHaveKey('members_only', true);
});

test('message wrapper serializes ephemeral recipient', function (): void {
    SpiritBox::sendMessage('Hello', chatId: 123, ephemeralMessageParameters: new EphemeralMessageParameters(456));

    expect($this->api->method->getData())->toHaveKey('ephemeral_message_parameters', ['receiver_user_id' => 456]);
});

test('rich message and live photo wrappers use new upstream methods', function (): void {
    SpiritBox::sendRichMessage(new InputRichMessage(html: '<b>Hello</b>'), chatId: 123);
    expect($this->api->method->getApiMethod())->toBe('sendRichMessage')
        ->and($this->api->method->getData())->toHaveKey('rich_message', ['html' => '<b>Hello</b>']);

    SpiritBox::sendLivePhoto('live-file-id', 'photo-file-id', chatId: 123);
    expect($this->api->method->getApiMethod())->toBe('sendLivePhoto')
        ->and($this->api->method->getData())->toHaveKey('live_photo', 'live-file-id');
});

test('draft wrapper forwards stop options', function (): void {
    SpiritBox::sendMessageDraft(9, 'Working', chatId: 123, canStop: true, keepOnStop: false);

    expect($this->api->method->getData())->toHaveKey('can_stop', true)
        ->toHaveKey('keep_on_stop', false);

    SpiritBox::sendRichMessageDraft(10, new InputRichMessage(markdown: '**Working**'), chatId: 123, canStop: true);
    expect($this->api->method->getApiMethod())->toBe('sendRichMessageDraft')
        ->and($this->api->method->getData())->toHaveKey('can_stop', true);
});

test('edit message text accepts a rich message without plain text', function (): void {
    SpiritBox::editMessageText(inlineMessageId: 'inline-1', richMessage: new InputRichMessage(html: '<b>Updated</b>'));

    expect($this->api->method->getData())->toHaveKey('rich_message', ['html' => '<b>Updated</b>']);
});

test('widget wrappers forward widget payloads', function (): void {
    SpiritBox::sendWidget('<b>Widget</b>', chatId: 123, parseMode: 'HTML', publicData: 'public');
    expect($this->api->method->getApiMethod())->toBe('sendWidget')
        ->and($this->api->method->getData())
        ->toHaveKey('chat_id', 123)
        ->toHaveKey('html', '<b>Widget</b>')
        ->toHaveKey('parse_mode', 'HTML')
        ->toHaveKey('public_data', 'public');

    SpiritBox::sendSharedWidget('widget-1', chatId: 123, chatData: 'private');
    expect($this->api->method->getApiMethod())->toBe('sendSharedWidget')
        ->and($this->api->method->getData())
        ->toHaveKey('chat_id', 123)
        ->toHaveKey('widget_id', 'widget-1')
        ->toHaveKey('chat_data', 'private');
});

test('widget query wrappers forward payloads', function (): void {
    SpiritBox::answerWidgetQuery('query-1', 'answer');
    expect($this->api->method->getApiMethod())->toBe('answerWidgetQuery')
        ->and($this->api->method->getData())
        ->toHaveKey('widget_query_id', 'query-1')
        ->toHaveKey('data', 'answer');

    SpiritBox::editMessageWidgetData(inlineMessageId: 'inline-1', publicData: 'updated');
    expect($this->api->method->getApiMethod())->toBe('editMessageWidgetData')
        ->and($this->api->method->getData())
        ->toHaveKey('inline_message_id', 'inline-1')
        ->toHaveKey('public_data', 'updated')
        ->not->toHaveKey('chat_id');

    SpiritBox::editSharedWidgetData('widget-1', 'public', cacheTime: 30);
    expect($this->api->method->getApiMethod())->toBe('editSharedWidgetData')
        ->and($this->api->method->getData())
        ->toHaveKey('widget_id', 'widget-1')
        ->toHaveKey('public_data', 'public')
        ->toHaveKey('cache_time', 30);
});

test('settings and business gift wrappers forward payloads', function (): void {
    SpiritBox::setMySettings(canJoinGroups: true, callbackQueryMode: 'inline');
    expect($this->api->method->getApiMethod())->toBe('setMySettings')
        ->and($this->api->method->getData())
        ->toHaveKey('can_join_groups', true)
        ->toHaveKey('callback_query_mode', 'inline');

    SpiritBox::deleteBusinessAccountGift('connection-1', 'gift-1');
    expect($this->api->method->getApiMethod())->toBe('deleteBusinessAccountGift')
        ->and($this->api->method->getData())
        ->toHaveKey('business_connection_id', 'connection-1')
        ->toHaveKey('owned_gift_id', 'gift-1');
});

test('send wrappers map chat context and required arguments', function (): void {
    SpiritBox::sendAnimation('animation-file', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('animation', 'animation-file')->toHaveKey('chat_id', 123);

    SpiritBox::sendAudio('audio-file', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('audio', 'audio-file')->toHaveKey('chat_id', 123);

    SpiritBox::sendContact('+10000000000', 'John', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('phone_number', '+10000000000')->toHaveKey('chat_id', 123);

    SpiritBox::sendDocument('document-file', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('document', 'document-file')->toHaveKey('chat_id', 123);

    SpiritBox::sendLocation(10.5, 20.5, chatId: 123);
    expect($this->api->method->getData())->toHaveKey('latitude', 10.5)->toHaveKey('longitude', 20.5)->toHaveKey('chat_id', 123);

    SpiritBox::sendPhoto('photo-file', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('photo', 'photo-file')->toHaveKey('chat_id', 123);

    SpiritBox::sendVenue(10.5, 20.5, 'Place', 'Address', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('title', 'Place')->toHaveKey('address', 'Address')->toHaveKey('chat_id', 123);

    SpiritBox::sendVideo('video-file', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('video', 'video-file')->toHaveKey('chat_id', 123);

    SpiritBox::sendVideoNote('video-note-file', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('video_note', 'video-note-file')->toHaveKey('chat_id', 123);

    SpiritBox::sendVoice('voice-file', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('voice', 'voice-file')->toHaveKey('chat_id', 123);

    SpiritBox::sendSticker('sticker-file', chatId: 123);
    expect($this->api->method->getData())->toHaveKey('sticker', 'sticker-file')->toHaveKey('chat_id', 123);
});

test('reply message preserves explicit reply parameters', function (): void {
    SpiritBox::replyMessage('Hello', chatId: 123, replyParameters: new ReplyParameters(messageId: 42));

    expect($this->api->method->getData())
        ->toHaveKey('reply_parameters', ['message_id' => 42]);
});

test('keyboard builders expose force reply and disabled buttons', function (): void {
    $button = new class extends AbstractCallbackButton
    {
        public function handle(): void {}
    };

    $button->setText('Unavailable')->setDisabled();

    expect($button->toButton()->toRequestArray())->toHaveKey('disabled', []);

    $inline = InlineKeyboardBuilder::create(forceReply: true);
    expect($inline->build()->toRequestArray())->toHaveKey('force_reply', true);

    $reply = ReplyKeyboardBuilder::create(forceReply: true);
    expect($reply->build()->toRequestArray())->toHaveKey('force_reply', true);
});

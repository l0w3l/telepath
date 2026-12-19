<?php

declare(strict_types=1);

namespace Lowel\Telepath\Facades;

use DateTimeImmutable;
use Illuminate\Support\Facades\Facade;
use Lowel\Telepath\Core\Router\Keyboard\KeyboardBuilderInterface;
use Phptg\BotApi\FailResult;
use Phptg\BotApi\Method\AnswerCallbackQuery;
use Phptg\BotApi\Method\AnswerWidgetQuery;
use Phptg\BotApi\Method\DeleteBusinessAccountGift;
use Phptg\BotApi\Method\DeleteChatPhoto;
use Phptg\BotApi\Method\DeleteChatStickerSet;
use Phptg\BotApi\Method\DeleteForumTopic;
use Phptg\BotApi\Method\DeleteMyCommands;
use Phptg\BotApi\Method\EditChatInviteLink;
use Phptg\BotApi\Method\EditChatSubscriptionInviteLink;
use Phptg\BotApi\Method\EditForumTopic;
use Phptg\BotApi\Method\EditGeneralForumTopic;
use Phptg\BotApi\Method\EditMessageChecklist;
use Phptg\BotApi\Method\EditMessageWidgetData;
use Phptg\BotApi\Method\EditSharedWidgetData;
use Phptg\BotApi\Method\EditStory;
use Phptg\BotApi\Method\Game\SendGame;
use Phptg\BotApi\Method\GetChatShareThemeBackdrops;
use Phptg\BotApi\Method\GetUniqueGift;
use Phptg\BotApi\Method\Payment\EditUserStarSubscription;
use Phptg\BotApi\Method\Payment\SendInvoice;
use Phptg\BotApi\Method\SendAnimation;
use Phptg\BotApi\Method\SendAudio;
use Phptg\BotApi\Method\SendChatAction;
use Phptg\BotApi\Method\SendChecklist;
use Phptg\BotApi\Method\SendContact;
use Phptg\BotApi\Method\SendDice;
use Phptg\BotApi\Method\SendDocument;
use Phptg\BotApi\Method\SendLivePhoto;
use Phptg\BotApi\Method\SendLocation;
use Phptg\BotApi\Method\SendMediaGroup;
use Phptg\BotApi\Method\SendMessage;
use Phptg\BotApi\Method\SendMessageDraft;
use Phptg\BotApi\Method\SendPaidMedia;
use Phptg\BotApi\Method\SendPhoto;
use Phptg\BotApi\Method\SendPoll;
use Phptg\BotApi\Method\SendRichMessage;
use Phptg\BotApi\Method\SendRichMessageDraft;
use Phptg\BotApi\Method\SendSharedWidget;
use Phptg\BotApi\Method\SendVenue;
use Phptg\BotApi\Method\SendVideo;
use Phptg\BotApi\Method\SendVideoNote;
use Phptg\BotApi\Method\SendVoice;
use Phptg\BotApi\Method\SendWidget;
use Phptg\BotApi\Method\SetMySettings;
use Phptg\BotApi\Method\Sticker\DeleteStickerFromSet;
use Phptg\BotApi\Method\Sticker\DeleteStickerSet;
use Phptg\BotApi\Method\Sticker\SendGift;
use Phptg\BotApi\Method\Sticker\SendSticker;
use Phptg\BotApi\Method\UpdatingMessage\DeleteBusinessMessages;
use Phptg\BotApi\Method\UpdatingMessage\DeleteMessage;
use Phptg\BotApi\Method\UpdatingMessage\DeleteMessages;
use Phptg\BotApi\Method\UpdatingMessage\EditMessageCaption;
use Phptg\BotApi\Method\UpdatingMessage\EditMessageLiveLocation;
use Phptg\BotApi\Method\UpdatingMessage\EditMessageMedia;
use Phptg\BotApi\Method\UpdatingMessage\EditMessageReplyMarkup;
use Phptg\BotApi\Method\UpdatingMessage\EditMessageText;
use Phptg\BotApi\TelegramBotApi;
use Phptg\BotApi\Type\BotCommandScope;
use Phptg\BotApi\Type\ChatInviteLink;
use Phptg\BotApi\Type\ChatShareThemeBackdrops;
use Phptg\BotApi\Type\EphemeralMessageParameters;
use Phptg\BotApi\Type\ForceReply;
use Phptg\BotApi\Type\InlineKeyboardMarkup;
use Phptg\BotApi\Type\InputChecklist;
use Phptg\BotApi\Type\InputFile;
use Phptg\BotApi\Type\InputMedia;
use Phptg\BotApi\Type\InputMediaAudio;
use Phptg\BotApi\Type\InputMediaDocument;
use Phptg\BotApi\Type\InputMediaPhoto;
use Phptg\BotApi\Type\InputMediaVideo;
use Phptg\BotApi\Type\InputPaidMedia;
use Phptg\BotApi\Type\InputPollMedia;
use Phptg\BotApi\Type\InputPollOption;
use Phptg\BotApi\Type\InputRichMessage;
use Phptg\BotApi\Type\InputStoryContent;
use Phptg\BotApi\Type\LinkPreviewOptions;
use Phptg\BotApi\Type\Message;
use Phptg\BotApi\Type\MessageEntity;
use Phptg\BotApi\Type\Payment\LabeledPrice;
use Phptg\BotApi\Type\ReplyKeyboardMarkup;
use Phptg\BotApi\Type\ReplyKeyboardRemove;
use Phptg\BotApi\Type\ReplyParameters;
use Phptg\BotApi\Type\Story;
use Phptg\BotApi\Type\StoryArea;
use Phptg\BotApi\Type\SuggestedPostParameters;
use Phptg\BotApi\Type\UniqueGift;
use SensitiveParameter;

/**
 * @mixin TelegramBotApi
 */
class SpiritBox extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return TelegramBotApi::class;
    }

    /**
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @see https://core.telegram.org/bots/api#sendanimation
     * @link TelegramBotApi::sendAnimation()
     */
    public static function sendAnimation(
        InputFile|string $animation,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?int $duration = null,
        ?int $width = null,
        ?int $height = null,
        InputFile|string|null $thumbnail = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $hasSpoiler = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendAnimation(
                animation: $animation,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                duration: $duration,
                width: $width,
                height: $height,
                thumbnail: $thumbnail,
                caption: $caption,
                parseMode: $parseMode ?? Extrasense::profile()->parseMode,
                captionEntities: $captionEntities,
                showCaptionAboveMedia: $showCaptionAboveMedia,
                hasSpoiler: $hasSpoiler,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @see https://core.telegram.org/bots/api#sendaudio
     * @link TelegramBotApi::sendAudio()
     */
    public static function sendAudio(
        string|InputFile $audio,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?int $duration = null,
        ?string $performer = null,
        ?string $title = null,
        string|InputFile|null $thumbnail = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendAudio(
                audio: $audio,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                caption: $caption,
                parseMode: $parseMode ?? Extrasense::profile()->parseMode,
                captionEntities: $captionEntities,
                duration: $duration,
                performer: $performer,
                title: $title,
                thumbnail: $thumbnail,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendchataction
     * @link TelegramBotApi::sendChatAction()
     */
    public static function sendChatAction(
        string $action,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
    ): FailResult|true {
        return self::call(
            new SendChatAction(
                $chatId ?? Extrasense::chat()->id,
                $action,
                $businessConnectionId,
                $messageThreadId,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendcontact
     * @link TelegramBotApi::sendContact()
     */
    public static function sendContact(
        string $phoneNumber,
        string $firstName,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $lastName = null,
        ?string $vcard = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendContact(
                phoneNumber: $phoneNumber,
                firstName: $firstName,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                lastName: $lastName,
                vcard: $vcard,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendchecklist
     * @link TelegramBotApi::sendChecklist()
     */
    public static function sendChecklist(
        string $businessConnectionId,
        InputChecklist $checklist,
        ?int $chatId = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        null|KeyboardBuilderInterface|InlineKeyboardMarkup $replyMarkup = null,
    ): FailResult|Message {
        return self::call(
            new SendChecklist(
                $businessConnectionId,
                $chatId ?? Extrasense::chat()->id,
                $checklist,
                $disableNotification,
                $protectContent,
                $messageEffectId,
                $replyParameters,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#senddice
     * @link TelegramBotApi::sendDice()
     */
    public static function sendDice(
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $emoji = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendDice(
                $chatId ?? Extrasense::chat()->id,
                $businessConnectionId,
                $messageThreadId,
                $emoji,
                $disableNotification,
                $protectContent,
                $messageEffectId,
                $replyParameters,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                $allowPaidBroadcast,
                $directMessagesTopicId,
                $suggestedPostParameters,
            ),
        );
    }

    /**
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @see https://core.telegram.org/bots/api#senddocument
     * @link TelegramBotApi::sendDocument()
     */
    public static function sendDocument(
        string|InputFile $document,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        string|InputFile|null $thumbnail = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $disableContentTypeDetection = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendDocument(
                document: $document,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                thumbnail: $thumbnail,
                caption: $caption,
                parseMode: $parseMode ?? Extrasense::profile()->parseMode,
                captionEntities: $captionEntities,
                disableContentTypeDetection: $disableContentTypeDetection,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendgame
     * @link TelegramBotApi::sendGame()
     */
    public static function sendGame(
        string $gameShortName,
        ?int $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        null|KeyboardBuilderInterface|InlineKeyboardMarkup $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
    ): FailResult|Message {
        return self::call(
            new SendGame(
                $chatId ?? Extrasense::chat()->id,
                $gameShortName,
                $businessConnectionId,
                $messageThreadId,
                $disableNotification,
                $protectContent,
                $messageEffectId,
                $replyParameters,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                $allowPaidBroadcast,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendgift
     *
     * @param  MessageEntity[]|null  $textEntities
     *
     * @link TelegramBotApi::sendGift()
     */
    public static function sendGift(
        string $giftId,
        ?int $userId = null,
        ?string $text = null,
        ?string $textParseMode = null,
        ?array $textEntities = null,
        ?bool $payForUpgrade = null,
        int|string|null $chatId = null,
    ): FailResult|true {
        return self::call(
            new SendGift(
                $userId ?? Extrasense::user()->id,
                $giftId,
                $text,
                $textParseMode ?? Extrasense::profile()->parseMode,
                $textEntities,
                $payForUpgrade,
                $chatId ?? Extrasense::chat()->id
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendinvoice
     *
     * @param  LabeledPrice[]  $prices
     * @param  int[]|null  $suggestedTipAmounts
     *
     * @link TelegramBotApi::sendInvoice()
     */
    public static function sendInvoice(
        string $title,
        string $description,
        string $payload,
        string $currency,
        array $prices,
        null|int|string $chatId = null,
        ?int $messageThreadId = null,
        #[SensitiveParameter]
        ?string $providerToken = null,
        ?int $maxTipAmount = null,
        ?array $suggestedTipAmounts = null,
        ?string $startParameter = null,
        ?string $providerData = null,
        ?string $photoUrl = null,
        ?int $photoSize = null,
        ?int $photoWidth = null,
        ?int $photoHeight = null,
        ?bool $needName = null,
        ?bool $needPhoneNumber = null,
        ?bool $needEmail = null,
        ?bool $needShippingAddress = null,
        ?bool $sendPhoneNumberToProvider = null,
        ?bool $sendEmailToProvider = null,
        ?bool $isFlexible = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        null|KeyboardBuilderInterface|InlineKeyboardMarkup $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendInvoice(
                $chatId ?? Extrasense::chat()->id,
                $title,
                $description,
                $payload,
                $currency,
                $prices,
                $messageThreadId,
                $providerToken,
                $maxTipAmount,
                $suggestedTipAmounts,
                $startParameter,
                $providerData,
                $photoUrl,
                $photoSize,
                $photoWidth,
                $photoHeight,
                $needName,
                $needPhoneNumber,
                $needEmail,
                $needShippingAddress,
                $sendPhoneNumberToProvider,
                $sendEmailToProvider,
                $isFlexible,
                $disableNotification,
                $protectContent,
                $messageEffectId,
                $replyParameters,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                $allowPaidBroadcast,
                $directMessagesTopicId,
                $suggestedPostParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendlocation
     * @link TelegramBotApi::sendLocation()
     */
    public static function sendLocation(
        float $latitude,
        float $longitude,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?float $horizontalAccuracy = null,
        ?int $livePeriod = null,
        ?int $heading = null,
        ?int $proximityAlertRadius = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendLocation(
                latitude: $latitude,
                longitude: $longitude,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                horizontalAccuracy: $horizontalAccuracy,
                livePeriod: $livePeriod,
                heading: $heading,
                proximityAlertRadius: $proximityAlertRadius,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendmediagroup
     *
     * @param  InputMediaAudio[]|InputMediaDocument[]|InputMediaPhoto[]|InputMediaVideo[]  $media
     * @return FailResult|Message[]
     *
     * @link TelegramBotApi::sendMediaGroup()
     */
    public static function sendMediaGroup(
        array $media,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
    ): FailResult|array {
        return self::call(
            new SendMediaGroup(
                $chatId ?? Extrasense::chat()->id,
                $media,
                $businessConnectionId,
                $messageThreadId,
                $disableNotification,
                $protectContent,
                $messageEffectId,
                $replyParameters,
                $allowPaidBroadcast,
                $directMessagesTopicId,
            ),
        );
    }

    /**
     * @param  MessageEntity[]|null  $entities
     *
     * @see https://core.telegram.org/bots/api#sendmessage
     * @link TelegramBotApi::sendMessage()
     */
    public static function sendMessage(
        string $text,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $parseMode = null,
        ?array $entities = null,
        ?LinkPreviewOptions $linkPreviewOptions = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendMessage(
                text: $text,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                parseMode: $parseMode ?? Extrasense::profile()->parseMode,
                entities: $entities,
                linkPreviewOptions: $linkPreviewOptions,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendpaidmedia
     *
     * @param  InputPaidMedia[]  $media
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @link TelegramBotApi::sendPaidMedia()
     */
    public static function sendPaidMedia(
        int $starCount,
        array $media,
        null|int|string $chatId = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?string $businessConnectionId = null,
        ?string $payload = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?int $messageThreadId = null,
    ): FailResult|Message {
        return self::call(
            new SendPaidMedia(
                $chatId ?? Extrasense::chat()->id,
                $starCount,
                $media,
                $caption,
                $parseMode ?? Extrasense::profile()->parseMode,
                $captionEntities,
                $showCaptionAboveMedia,
                $disableNotification,
                $protectContent,
                $replyParameters,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                $businessConnectionId,
                $payload,
                $allowPaidBroadcast,
                $directMessagesTopicId,
                $suggestedPostParameters,
                $messageThreadId,
            ),
        );
    }

    /**
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @see https://core.telegram.org/bots/api#sendphoto
     * @link TelegramBotApi::sendPhoto()
     */
    public static function sendPhoto(
        string|InputFile $photo,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $hasSpoiler = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendPhoto(
                photo: $photo,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                caption: $caption,
                parseMode: $parseMode ?? Extrasense::profile()->parseMode,
                captionEntities: $captionEntities,
                showCaptionAboveMedia: $showCaptionAboveMedia,
                hasSpoiler: $hasSpoiler,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    public static function sendRichMessage(
        InputRichMessage $richMessage,
        int|string|null $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(new SendRichMessage(
            chatId: $chatId ?? Extrasense::chat()->id,
            richMessage: $richMessage,
            businessConnectionId: $businessConnectionId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
            ephemeralMessageParameters: $ephemeralMessageParameters,
        ));
    }

    public static function sendLivePhoto(
        string|InputFile $livePhoto,
        string|InputFile $photo,
        int|string|null $chatId = null,
        ?string $caption = null,
        ?string $parseMode = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?int $directMessagesTopicId = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $hasSpoiler = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?ReplyParameters $replyParameters = null,
    ): FailResult|Message {
        return self::call(new SendLivePhoto(
            chatId: $chatId ?? Extrasense::chat()->id,
            livePhoto: $livePhoto,
            photo: $photo,
            businessConnectionId: $businessConnectionId,
            messageThreadId: $messageThreadId,
            directMessagesTopicId: $directMessagesTopicId,
            caption: $caption,
            parseMode: $parseMode ?? Extrasense::profile()->parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            hasSpoiler: $hasSpoiler,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            suggestedPostParameters: $suggestedPostParameters,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
            ephemeralMessageParameters: $ephemeralMessageParameters,
        ));
    }

    /**
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @see https://core.telegram.org/bots/api#sendwidget
     * @link TelegramBotApi::sendWidget()
     */
    public static function sendWidget(
        string $html,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?int $width = null,
        ?int $height = null,
        ?string $publicData = null,
        ?string $chatData = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $allowQueries = null,
        ?bool $isShared = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): FailResult|Message {
        return self::call(new SendWidget(
            chatId: $chatId ?? Extrasense::chat()->id,
            html: $html,
            messageThreadId: $messageThreadId,
            width: $width,
            height: $height,
            publicData: $publicData,
            chatData: $chatData,
            caption: $caption,
            parseMode: $parseMode ?? Extrasense::profile()->parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            allowQueries: $allowQueries,
            isShared: $isShared,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
        ));
    }

    /**
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @see https://core.telegram.org/bots/api#sendsharedwidget
     * @link TelegramBotApi::sendSharedWidget()
     */
    public static function sendSharedWidget(
        string $widgetId,
        int|string|null $chatId = null,
        ?int $messageThreadId = null,
        ?string $chatData = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?bool $allowPaidBroadcast = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
    ): FailResult|Message {
        return self::call(new SendSharedWidget(
            chatId: $chatId ?? Extrasense::chat()->id,
            widgetId: $widgetId,
            messageThreadId: $messageThreadId,
            chatData: $chatData,
            caption: $caption,
            parseMode: $parseMode ?? Extrasense::profile()->parseMode,
            captionEntities: $captionEntities,
            showCaptionAboveMedia: $showCaptionAboveMedia,
            disableNotification: $disableNotification,
            protectContent: $protectContent,
            allowPaidBroadcast: $allowPaidBroadcast,
            messageEffectId: $messageEffectId,
            replyParameters: $replyParameters,
            replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
        ));
    }

    public static function sendMessageDraft(
        int $draftId,
        ?string $text = null,
        ?int $chatId = null,
        ?int $messageThreadId = null,
        ?string $parseMode = null,
        ?array $entities = null,
        ?bool $canStop = null,
        ?bool $keepOnStop = null,
    ): FailResult|true {
        return self::call(new SendMessageDraft(
            chatId: $chatId ?? Extrasense::chat()->id,
            draftId: $draftId,
            text: $text,
            messageThreadId: $messageThreadId,
            parseMode: $parseMode ?? Extrasense::profile()->parseMode,
            entities: $entities,
            canStop: $canStop,
            keepOnStop: $keepOnStop,
        ));
    }

    public static function sendRichMessageDraft(
        int $draftId,
        InputRichMessage $richMessage,
        ?int $chatId = null,
        ?int $messageThreadId = null,
        ?bool $canStop = null,
        ?bool $keepOnStop = null,
    ): FailResult|true {
        return self::call(new SendRichMessageDraft(
            chatId: $chatId ?? Extrasense::chat()->id,
            draftId: $draftId,
            richMessage: $richMessage,
            messageThreadId: $messageThreadId,
            canStop: $canStop,
            keepOnStop: $keepOnStop,
        ));
    }

    /**
     * @param  InputPollOption[]  $options
     * @param  MessageEntity[]|null  $questionEntities
     * @param  MessageEntity[]|null  $explanationEntities
     *
     * @see https://core.telegram.org/bots/api#sendpoll
     * @link TelegramBotApi::sendPoll()
     */
    public static function sendPoll(
        string $question,
        array $options,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $questionParseMode = null,
        ?array $questionEntities = null,
        ?bool $isAnonymous = null,
        ?string $type = null,
        ?bool $allowsMultipleAnswers = null,
        ?int $correctOptionId = null,
        ?string $explanation = null,
        ?string $explanationParseMode = null,
        ?array $explanationEntities = null,
        ?int $openPeriod = null,
        ?DateTimeImmutable $closeDate = null,
        ?bool $isClosed = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?array $correctOptionIds = null,
        ?InputPollMedia $explanationMedia = null,
        ?InputPollMedia $media = null,
        ?bool $allowsRevoting = null,
        ?bool $shuffleOptions = null,
        ?bool $allowAddingOptions = null,
        ?bool $hideResultsUntilCloses = null,
        ?bool $membersOnly = null,
        ?array $countryCodes = null,
        ?string $description = null,
        ?string $descriptionParseMode = null,
        ?array $descriptionEntities = null,
    ): FailResult|Message {
        return self::call(
            new SendPoll(
                chatId: $chatId ?? Extrasense::chat()->id,
                question: $question,
                options: $options,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                questionParseMode: $questionParseMode,
                questionEntities: $questionEntities,
                isAnonymous: $isAnonymous,
                type: $type,
                allowsMultipleAnswers: $allowsMultipleAnswers,
                correctOptionIds: $correctOptionIds ?? ($correctOptionId !== null ? [$correctOptionId] : null),
                explanation: $explanation,
                explanationParseMode: $explanationParseMode,
                explanationEntities: $explanationEntities,
                explanationMedia: $explanationMedia,
                openPeriod: $openPeriod,
                closeDate: $closeDate,
                isClosed: $isClosed,
                media: $media,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                allowsRevoting: $allowsRevoting,
                shuffleOptions: $shuffleOptions,
                allowAddingOptions: $allowAddingOptions,
                hideResultsUntilCloses: $hideResultsUntilCloses,
                membersOnly: $membersOnly,
                countryCodes: $countryCodes,
                description: $description,
                descriptionParseMode: $descriptionParseMode,
                descriptionEntities: $descriptionEntities,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendsticker
     * @link TelegramBotApi::sendSticker()
     */
    public static function sendSticker(
        InputFile|string $sticker,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $emoji = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendSticker(
                sticker: $sticker,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                emoji: $emoji,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendvenue
     * @link TelegramBotApi::sendVenue()
     */
    public static function sendVenue(
        float $latitude,
        float $longitude,
        string $title,
        string $address,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $foursquareId = null,
        ?string $foursquareType = null,
        ?string $googlePlaceId = null,
        ?string $googlePlaceType = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendVenue(
                latitude: $latitude,
                longitude: $longitude,
                title: $title,
                address: $address,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                foursquareId: $foursquareId,
                foursquareType: $foursquareType,
                googlePlaceId: $googlePlaceId,
                googlePlaceType: $googlePlaceType,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @see https://core.telegram.org/bots/api#sendvideo
     * @link TelegramBotApi::sendVideo()
     */
    public static function sendVideo(
        string|InputFile $video,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?int $duration = null,
        ?int $width = null,
        ?int $height = null,
        string|InputFile|null $thumbnail = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        ?bool $hasSpoiler = null,
        ?bool $supportsStreaming = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        string|InputFile|null $cover = null,
        ?int $startTimestamp = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendVideo(
                video: $video,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                duration: $duration,
                width: $width,
                height: $height,
                thumbnail: $thumbnail,
                caption: $caption,
                parseMode: $parseMode ?? Extrasense::profile()->parseMode,
                captionEntities: $captionEntities,
                showCaptionAboveMedia: $showCaptionAboveMedia,
                hasSpoiler: $hasSpoiler,
                supportsStreaming: $supportsStreaming,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                cover: $cover,
                startTimestamp: $startTimestamp,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#sendvideonote
     * @link TelegramBotApi::sendVideoNote()
     */
    public static function sendVideoNote(
        string|InputFile $videoNote,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?int $duration = null,
        ?int $length = null,
        string|InputFile|null $thumbnail = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendVideoNote(
                videoNote: $videoNote,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                duration: $duration,
                length: $length,
                thumbnail: $thumbnail,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @see https://core.telegram.org/bots/api#sendvoice
     * @link TelegramBotApi::sendVoice()
     */
    public static function sendVoice(
        string|InputFile $voice,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?int $duration = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendVoice(
                voice: $voice,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                caption: $caption,
                parseMode: $parseMode ?? Extrasense::profile()->parseMode,
                captionEntities: $captionEntities,
                duration: $duration,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters,
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editchatinvitelink
     * @link TelegramBotApi::editChatInviteLink()
     */
    public static function editChatInviteLink(
        string $inviteLink,
        null|int|string $chatId = null,
        ?string $name = null,
        ?DateTimeImmutable $expireDate = null,
        ?int $memberLimit = null,
        ?bool $createsJoinRequest = null,
    ): FailResult|ChatInviteLink {
        return self::call(
            new EditChatInviteLink($chatId ?? Extrasense::chat()->id, $inviteLink, $name, $expireDate, $memberLimit, $createsJoinRequest),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editchatsubscriptioninvitelink
     * @link TelegramBotApi::editChatSubscriptionInviteLink()
     */
    public static function editChatSubscriptionInviteLink(
        string $inviteLink,
        null|int|string $chatId = null,
        ?string $name = null,
    ): FailResult|ChatInviteLink {
        return self::call(
            new EditChatSubscriptionInviteLink($chatId ?? Extrasense::chat()->id, $inviteLink, $name),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editforumtopic
     * @link TelegramBotApi::editForumTopic()
     */
    public static function editForumTopic(
        int $messageThreadId,
        null|int|string $chatId = null,
        ?string $name = null,
        ?string $iconCustomEmojiId = null,
    ): FailResult|true {
        return self::call(
            new EditForumTopic($chatId ?? Extrasense::chat()->id, $messageThreadId, $name, $iconCustomEmojiId),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editgeneralforumtopic
     * @link TelegramBotApi::editGeneralForumTopic()
     */
    public static function editGeneralForumTopic(string $name, null|int|string $chatId = null): FailResult|true
    {
        return self::call(
            new EditGeneralForumTopic($chatId ?? Extrasense::chat()->id, $name),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editmessagecaption
     *
     * @param  MessageEntity[]|null  $captionEntities
     *
     * @link TelegramBotApi::editMessageCaption()
     */
    public static function editMessageCaption(
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?bool $showCaptionAboveMedia = null,
        null|KeyboardBuilderInterface|InlineKeyboardMarkup $replyMarkup = null,
    ): FailResult|Message|true {
        return self::call(
            new EditMessageCaption(
                $businessConnectionId,
                ($inlineMessageId === null) ? $chatId ?? Extrasense::chat()->id : null,
                ($inlineMessageId === null) ? $messageId ?? Extrasense::message()->messageId : null,
                $inlineMessageId,
                $caption,
                $parseMode ?? Extrasense::profile()->parseMode,
                $captionEntities,
                $showCaptionAboveMedia,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editmessagelivelocation
     * @link TelegramBotApi::editMessageLiveLocation()
     */
    public static function editMessageLiveLocation(
        float $latitude,
        float $longitude,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?int $livePeriod = null,
        ?float $horizontalAccuracy = null,
        ?int $heading = null,
        ?int $proximityAlertRadius = null,
        null|KeyboardBuilderInterface|InlineKeyboardMarkup $replyMarkup = null,
    ): FailResult|Message|true {
        return self::call(
            new EditMessageLiveLocation(
                $latitude,
                $longitude,
                $businessConnectionId,
                ($inlineMessageId === null) ? $chatId ?? Extrasense::chat()->id : null,
                ($inlineMessageId === null) ? $messageId ?? Extrasense::message()->messageId : null,
                $inlineMessageId,
                $livePeriod,
                $horizontalAccuracy,
                $heading,
                $proximityAlertRadius,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editmessagemedia
     * @link TelegramBotApi::editMessageMedia()
     */
    public static function editMessageMedia(
        InputMedia $media,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        null|KeyboardBuilderInterface|InlineKeyboardMarkup $replyMarkup = null,
    ): FailResult|Message|true {
        return self::call(
            new EditMessageMedia(
                $media,
                $businessConnectionId,
                ($inlineMessageId === null) ? $chatId ?? Extrasense::chat()->id : null,
                ($inlineMessageId === null) ? $messageId ?? Extrasense::message()->messageId : null,
                $inlineMessageId,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editmessagechecklist
     * @link TelegramBotApi::editMessageChecklist()
     */
    public static function editMessageChecklist(
        string $businessConnectionId,
        InputChecklist $checklist,
        ?int $chatId = null,
        ?int $messageId = null,
        null|KeyboardBuilderInterface|InlineKeyboardMarkup $replyMarkup = null,
    ): FailResult|Message {
        return self::call(
            new EditMessageChecklist(
                $businessConnectionId,
                $chatId ?? Extrasense::chat()->id,
                $messageId ?? Extrasense::message()->messageId,
                $checklist,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editmessagereplymarkup
     * @link TelegramBotApi::editMessageReplyMarkup()
     */
    public static function editMessageReplyMarkup(
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        null|KeyboardBuilderInterface|InlineKeyboardMarkup $replyMarkup = null,
    ): FailResult|Message|true {
        return self::call(
            new EditMessageReplyMarkup(
                $businessConnectionId,
                ($inlineMessageId === null) ? $chatId ?? Extrasense::chat()->id : null,
                ($inlineMessageId === null) ? $messageId ?? Extrasense::message()->messageId : null,
                $inlineMessageId,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editmessagetext
     *
     * @param  MessageEntity[]|null  $entities
     *
     * @link TelegramBotApi::editMessageText()
     */
    public static function editMessageText(
        ?string $text = null,
        ?string $businessConnectionId = null,
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?string $parseMode = null,
        ?array $entities = null,
        ?LinkPreviewOptions $linkPreviewOptions = null,
        null|KeyboardBuilderInterface|InlineKeyboardMarkup $replyMarkup = null,
        ?InputRichMessage $richMessage = null,
    ): FailResult|Message|true {
        return self::call(
            new EditMessageText(
                $text,
                $businessConnectionId,
                ($inlineMessageId === null) ? $chatId ?? Extrasense::chat()->id : null,
                ($inlineMessageId === null) ? $messageId ?? Extrasense::message()->messageId : null,
                $inlineMessageId,
                $parseMode ?? Extrasense::profile()->parseMode,
                $entities,
                $linkPreviewOptions,
                $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                $richMessage,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editmessagewidgetdata
     * @link TelegramBotApi::editMessageWidgetData()
     */
    public static function editMessageWidgetData(
        int|string|null $chatId = null,
        ?int $messageId = null,
        ?string $inlineMessageId = null,
        ?string $publicData = null,
        ?string $chatData = null,
    ): FailResult|true {
        return self::call(
            new EditMessageWidgetData(
                chatId: $inlineMessageId === null ? $chatId ?? Extrasense::chat()->id : null,
                messageId: $inlineMessageId === null ? $messageId ?? Extrasense::message()->messageId : null,
                inlineMessageId: $inlineMessageId,
                publicData: $publicData,
                chatData: $chatData,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editsharedwidgetdata
     * @link TelegramBotApi::editSharedWidgetData()
     */
    public static function editSharedWidgetData(
        string $widgetId,
        string $publicData,
        ?int $cacheTime = null,
    ): FailResult|true {
        return self::call(
            new EditSharedWidgetData($widgetId, $publicData, $cacheTime),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#editstory
     *
     * @param  MessageEntity[]|null  $captionEntities
     * @param  StoryArea[]|null  $areas
     *
     * @link TelegramBotApi::editStory()
     */
    public static function editStory(
        string $businessConnectionId,
        int $storyId,
        InputStoryContent $content,
        ?string $caption = null,
        ?string $parseMode = null,
        ?array $captionEntities = null,
        ?array $areas = null,
    ): FailResult|Story {
        return self::call(
            new EditStory(
                $businessConnectionId,
                $storyId,
                $content,
                $caption,
                $parseMode ?? Extrasense::profile()->parseMode,
                $captionEntities,
                $areas,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#edituserstarsubscription
     * @link TelegramBotApi::editUserStarSubscription()
     */
    public static function editUserStarSubscription(
        string $telegramPaymentChargeId,
        bool $isCanceled,
        ?int $userId = null,
    ): FailResult|true {
        return self::call(
            new EditUserStarSubscription(
                $userId ?? Extrasense::user()->id,
                $telegramPaymentChargeId,
                $isCanceled,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#deletebusinessmessages
     *
     * @param  int[]  $messageIds
     */
    public static function deleteBusinessMessages(
        string $businessConnectionId,
        array $messageIds,
    ): FailResult|true {
        return self::call(
            new DeleteBusinessMessages($businessConnectionId, $messageIds),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#deletechatphoto
     */
    public static function deleteChatPhoto(int|string $chatId): FailResult|true
    {
        return self::call(
            new DeleteChatPhoto($chatId),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#deletechatstickerset
     */
    public static function deleteChatStickerSet(int|string $chatId): FailResult|true
    {
        return self::call(
            new DeleteChatStickerSet($chatId),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#deleteforumtopic
     */
    public static function deleteForumTopic(int $messageThreadId, null|int|string $chatId = null): FailResult|true
    {
        return self::call(new DeleteForumTopic($chatId ?? Extrasense::chat()->id, $messageThreadId));
    }

    /**
     * @see https://core.telegram.org/bots/api#deletemessage
     */
    public static function deleteMessage(null|int|string $chatId = null, ?int $messageId = null): FailResult|true
    {
        return self::call(new DeleteMessage($chatId ?? Extrasense::chat()->id, $messageId ?? Extrasense::message()->messageId));
    }

    /**
     * @see https://core.telegram.org/bots/api#deletemessages
     *
     * @param  int[]  $messageIds
     */
    public static function deleteMessages(array $messageIds, null|int|string $chatId = null): FailResult|true
    {
        return self::call(new DeleteMessages($chatId ?? Extrasense::chat()->id, $messageIds));
    }

    /**
     * @see https://core.telegram.org/bots/api#deletemycommands
     */
    public static function deleteMyCommands(?BotCommandScope $scope = null, ?string $languageCode = null): FailResult|true
    {
        return self::call(new DeleteMyCommands($scope, $languageCode));
    }

    /**
     * @see https://core.telegram.org/bots/api#deletestickerfromset
     */
    public static function deleteStickerFromSet(string $sticker): FailResult|true
    {
        return self::call(
            new DeleteStickerFromSet($sticker),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#deletestickerset
     */
    public static function deleteStickerSet(string $name): FailResult|true
    {
        return self::call(new DeleteStickerSet($name));
    }

    /**
     * @param  MessageEntity[]|null  $entities
     */
    public static function replyMessage(
        string $text,
        null|int|string $chatId = null,
        ?string $businessConnectionId = null,
        ?int $messageThreadId = null,
        ?string $parseMode = null,
        ?array $entities = null,
        ?LinkPreviewOptions $linkPreviewOptions = null,
        ?bool $disableNotification = null,
        ?bool $protectContent = null,
        ?string $messageEffectId = null,
        ?ReplyParameters $replyParameters = null,
        KeyboardBuilderInterface|InlineKeyboardMarkup|ReplyKeyboardMarkup|ReplyKeyboardRemove|ForceReply|null $replyMarkup = null,
        ?bool $allowPaidBroadcast = null,
        ?int $directMessagesTopicId = null,
        ?SuggestedPostParameters $suggestedPostParameters = null,
        ?EphemeralMessageParameters $ephemeralMessageParameters = null,
    ): FailResult|Message {
        return self::call(
            new SendMessage(
                text: $text,
                chatId: $chatId ?? Extrasense::chat()->id,
                businessConnectionId: $businessConnectionId,
                messageThreadId: $messageThreadId,
                parseMode: $parseMode ?? Extrasense::profile()->parseMode,
                entities: $entities,
                linkPreviewOptions: $linkPreviewOptions,
                disableNotification: $disableNotification,
                protectContent: $protectContent,
                messageEffectId: $messageEffectId,
                replyParameters: $replyParameters ?? new ReplyParameters(Extrasense::message()->messageId),
                replyMarkup: $replyMarkup instanceof KeyboardBuilderInterface ? $replyMarkup->build() : $replyMarkup,
                allowPaidBroadcast: $allowPaidBroadcast,
                directMessagesTopicId: $directMessagesTopicId,
                suggestedPostParameters: $suggestedPostParameters,
                ephemeralMessageParameters: $ephemeralMessageParameters,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#answercallbackquery
     * @link TelegramBotApi::answerCallbackQuery()
     */
    public static function answerCallbackQuery(
        ?string $callbackQueryId = null,
        ?string $text = null,
        ?bool $showAlert = null,
        ?string $url = null,
        ?int $cacheTime = null,
    ): FailResult|true {
        return self::call(
            new AnswerCallbackQuery($callbackQueryId ?? Extrasense::update()->callbackQuery->id, $text, $showAlert, $url, $cacheTime),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#answerwidgetquery
     * @link TelegramBotApi::answerWidgetQuery()
     */
    public static function answerWidgetQuery(
        ?string $widgetQueryId = null,
        ?string $data = null,
    ): FailResult|true {
        if ($widgetQueryId === null) {
            $update = Extrasense::update();

            $widgetQueryId = match (true) {
                $update->widgetQuery !== null => $update->widgetQuery->id,
                $update->sharedWidgetQuery !== null => $update->sharedWidgetQuery->id,
                default => null,
            };
        }

        if ($widgetQueryId === null) {
            throw new \RuntimeException('Widget query not found in current context');
        }

        return self::call(
            new AnswerWidgetQuery(
                widgetQueryId: $widgetQueryId,
                data: $data,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#setmysettings
     * @link TelegramBotApi::setMySettings()
     */
    public static function setMySettings(
        ?bool $supportsInlineQueries = null,
        ?string $inlineQueryPlaceholder = null,
        ?bool $needsInlineQueryLocation = null,
        ?int $inlineFeedbackShareDenominator = null,
        ?bool $canJoinGroups = null,
        ?bool $canReadAllGroupMessages = null,
        ?bool $canConnectToBusiness = null,
        ?bool $canManageBots = null,
        ?bool $supportsGuestQueries = null,
        ?bool $supportsJoinRequestQueries = null,
        ?bool $hasTopicsEnabled = null,
        ?bool $allowsUsersToCreateTopics = null,
        ?bool $hasTopicSidebar = null,
        ?bool $canCommunicateWithBots = null,
        ?string $callbackQueryMode = null,
    ): FailResult|true {
        return self::call(
            new SetMySettings(
                supportsInlineQueries: $supportsInlineQueries,
                inlineQueryPlaceholder: $inlineQueryPlaceholder,
                needsInlineQueryLocation: $needsInlineQueryLocation,
                inlineFeedbackShareDenominator: $inlineFeedbackShareDenominator,
                canJoinGroups: $canJoinGroups,
                canReadAllGroupMessages: $canReadAllGroupMessages,
                canConnectToBusiness: $canConnectToBusiness,
                canManageBots: $canManageBots,
                supportsGuestQueries: $supportsGuestQueries,
                supportsJoinRequestQueries: $supportsJoinRequestQueries,
                hasTopicsEnabled: $hasTopicsEnabled,
                allowsUsersToCreateTopics: $allowsUsersToCreateTopics,
                hasTopicSidebar: $hasTopicSidebar,
                canCommunicateWithBots: $canCommunicateWithBots,
                callbackQueryMode: $callbackQueryMode,
            ),
        );
    }

    /**
     * @see https://core.telegram.org/bots/api#getchatsharethemebackdrops
     * @link TelegramBotApi::getChatShareThemeBackdrops()
     */
    public static function getChatShareThemeBackdrops(): FailResult|ChatShareThemeBackdrops
    {
        return self::call(new GetChatShareThemeBackdrops);
    }

    /**
     * @see https://core.telegram.org/bots/api#getuniquegift
     * @link TelegramBotApi::getUniqueGift()
     */
    public static function getUniqueGift(string $name): FailResult|UniqueGift
    {
        return self::call(new GetUniqueGift($name));
    }

    /**
     * @see https://core.telegram.org/bots/api#deletebusinessaccountgift
     * @link TelegramBotApi::deleteBusinessAccountGift()
     */
    public static function deleteBusinessAccountGift(
        string $businessConnectionId,
        string $ownedGiftId,
    ): FailResult|true {
        return self::call(new DeleteBusinessAccountGift($businessConnectionId, $ownedGiftId));
    }
}

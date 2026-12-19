<?php

declare(strict_types=1);

namespace Lowel\Telepath\Components\Context;

use Illuminate\Contracts\Foundation\Application;
use Lowel\Telepath\Config\Profile;
use Lowel\Telepath\Enums\UpdateTypeEnum;
use Lowel\Telepath\Exceptions\ChatNotFoundInCurrentContextException;
use Lowel\Telepath\Exceptions\MessageNotFoundInCurrentContextException;
use Lowel\Telepath\Exceptions\UpdateNotFoundInCurrentContextException;
use Lowel\Telepath\Exceptions\UserNotFoundInCurrentContextException;
use Phptg\BotApi\Type\Chat;
use Phptg\BotApi\Type\Message;
use Phptg\BotApi\Type\Update\Update;
use Phptg\BotApi\Type\User;

class Context implements ContextInterface
{
    private ?Update $update = null;

    private ?UpdateTypeEnum $type = null;

    private bool $userResolved = false;

    private ?User $user = null;

    private bool $messageResolved = false;

    private ?Message $message = null;

    private bool $chatResolved = false;

    private ?Chat $chat = null;

    /**
     * @var array<string, Profile>
     */
    private array $profiles = [];

    public static function register(Application $app): void
    {
        $app->singleton(Context::class, fn () => new self);
        $app->singleton(ContextInterface::class, fn ($app) => $app->make(Context::class));

        $app->bind(Chat::class, fn ($app) => $app->make(ContextInterface::class)->chat());
        $app->bind(Message::class, fn ($app) => $app->make(ContextInterface::class)->message());
        $app->bind(User::class, fn ($app) => $app->make(ContextInterface::class)->user());
        $app->bind(Update::class, fn ($app) => $app->make(ContextInterface::class)->update());
    }

    public function onBefore(Update $update): void
    {
        $this->update = $update;
        $this->resetCache();
    }

    public function setType(UpdateTypeEnum $type): void
    {
        $this->type = $type;
    }

    public function onAfter(Update $update): void
    {
        $this->update = null;
        $this->type = null;
        $this->resetCache();
    }

    public function update(): Update
    {
        return $this->update ?? throw new UpdateNotFoundInCurrentContextException('Update not found in current context');
    }

    public function type(): UpdateTypeEnum
    {
        return $this->type ?? throw new UpdateNotFoundInCurrentContextException('Update not found in current context');
    }

    public function user(): User
    {
        $this->update();

        return $this->findUser() ?? throw new UserNotFoundInCurrentContextException(
            'User not found in current context',
            previous: $this->findMessage() === null
                ? new MessageNotFoundInCurrentContextException('Message not found in current context')
                : null,
        );
    }

    public function message(): Message
    {
        $this->update();

        return $this->findMessage() ?? throw new MessageNotFoundInCurrentContextException('Message not found in current context');
    }

    public function chat(): Chat
    {
        $this->update();

        return $this->findChat() ?? throw new ChatNotFoundInCurrentContextException('Chat not found in current context');
    }

    public function profile(?string $profileKey = null): Profile
    {
        $profileKey ??= (string) config('telepath.profile');

        return $this->profiles[$profileKey] ??= new Profile($profileKey);
    }

    public function imaginate(Update $dream, callable $callback): void
    {
        $reality = $this->update;
        $realityCache = $this->snapshotCache();

        try {
            $this->update = $dream;
            $this->resetCache();
            $callback();
        } finally {
            $this->update = $reality;
            $this->restoreCache($realityCache);
        }
    }

    public function replicate(Update $update): self
    {
        $replicate = new self;

        $replicate->onBefore($update);

        return $replicate;
    }

    private function findUser(): ?User
    {
        if ($this->userResolved) {
            return $this->user;
        }

        $this->userResolved = true;

        $update = $this->update;

        if ($update === null) {
            return $this->user = null;
        }

        $user = $update->businessConnection->user
            ?? $update->managedBot->user
            ?? $update->subscription->user
            ?? $update->messageReaction->user
            ?? $update->inlineQuery->from
            ?? $update->chosenInlineResult->from
            ?? $update->callbackQuery->from
            ?? $update->shippingQuery->from
            ?? $update->preCheckoutQuery->from
            ?? $update->pollAnswer->user
            ?? $update->chatMember->from
            ?? $update->myChatMember->from
            ?? $update->chatJoinRequest->from
            ?? $update->purchasedPaidMedia->from
            ?? $update->widgetQuery->from
            ?? $update->sharedWidgetQuery->from
            ?? $update->chatBoost?->boost?->source?->getUser()
            ?? null;

        if ($user === null) {
            $message = $this->findMessage();

            $user = $message->from
                ?? $message->viaBot
                ?? $message->leftChatMember
                ?? $message->senderBusinessBot
                ?? null;
        }

        return $this->user = $user;
    }

    private function findMessage(): ?Message
    {
        if ($this->messageResolved) {
            return $this->message;
        }

        $this->messageResolved = true;

        $update = $this->update;

        if ($update === null) {
            return $this->message = null;
        }

        $callbackMessage = $update->callbackQuery?->message;

        return $this->message = $update->message
            ?? $update->guestMessage
            ?? $update->editedMessage
            ?? $update->businessMessage
            ?? $update->editedBusinessMessage
            ?? $update->channelPost
            ?? $update->editedChannelPost
            ?? ($callbackMessage instanceof Message ? $callbackMessage : null);
    }

    private function findChat(): ?Chat
    {
        if ($this->chatResolved) {
            return $this->chat;
        }

        $this->chatResolved = true;

        if ($this->update === null) {
            return $this->chat = null;
        }

        $message = $this->findMessage();

        if ($message !== null) {
            return $this->chat = $message->chat;
        }

        $update = $this->update;

        return $this->chat = $update->deletedBusinessMessages->chat
            ?? $update->stoppedMessageGeneration->chat
            ?? $update->widgetQuery->chat
            ?? $update->messageReaction->chat
            ?? $update->messageReactionCount->chat
            ?? $update->pollAnswer->voterChat
            ?? $update->chatMember->chat
            ?? $update->myChatMember->chat
            ?? $update->chatJoinRequest->chat
            ?? $update->chatBoost->chat
            ?? $update->removedChatBoost->chat
            ?? $update->messageReaction->actorChat
            ?? null;
    }

    private function resetCache(): void
    {
        $this->userResolved = false;
        $this->user = null;
        $this->messageResolved = false;
        $this->message = null;
        $this->chatResolved = false;
        $this->chat = null;
    }

    /**
     * @return array{
     *     userResolved: bool,
     *     user: ?User,
     *     messageResolved: bool,
     *     message: ?Message,
     *     chatResolved: bool,
     *     chat: ?Chat,
     * }
     */
    private function snapshotCache(): array
    {
        return [
            'userResolved' => $this->userResolved,
            'user' => $this->user,
            'messageResolved' => $this->messageResolved,
            'message' => $this->message,
            'chatResolved' => $this->chatResolved,
            'chat' => $this->chat,
        ];
    }

    /**
     * @param  array{
     *     userResolved: bool,
     *     user: ?User,
     *     messageResolved: bool,
     *     message: ?Message,
     *     chatResolved: bool,
     *     chat: ?Chat,
     * }  $cache
     */
    private function restoreCache(array $cache): void
    {
        $this->userResolved = $cache['userResolved'];
        $this->user = $cache['user'];
        $this->messageResolved = $cache['messageResolved'];
        $this->message = $cache['message'];
        $this->chatResolved = $cache['chatResolved'];
        $this->chat = $cache['chat'];
    }
}

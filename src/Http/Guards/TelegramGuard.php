<?php

declare(strict_types=1);

namespace Lowel\Telepath\Http\Guards;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Guard;
use Lowel\Telepath\Exceptions\UpdateNotFoundInCurrentContextException;
use Lowel\Telepath\Exceptions\UserNotFoundInCurrentContextException;
use Lowel\Telepath\Facades\Extrasense;
use Lowel\Telepath\Models\TgUser;
use Phptg\BotApi\Type\Update\Update;

class TelegramGuard implements Guard
{
    protected ?Authenticatable $tgUser = null;

    private ?int $tgUserUpdateId = null;

    public function __construct(public ?Update $update = null) {}

    /**
     * @throws UserNotFoundInCurrentContextException
     * @throws UpdateNotFoundInCurrentContextException
     */
    public function user(): ?Authenticatable
    {
        $update = $this->resolveUpdate();

        $this->syncUserWithUpdateId($update->updateId);

        if ($this->tgUser) {
            return $this->tgUser;
        }

        $telegramId = Extrasense::replicate($update)->user()->id;

        $this->tgUser = TgUser::where('telegram_id', $telegramId)->first();

        return $this->tgUser;
    }

    /**
     * @throws UpdateNotFoundInCurrentContextException
     */
    protected function resolveUpdate(): Update
    {
        return $this->update ?? Extrasense::update();
    }

    protected function resolveUpdateId(): ?int
    {
        if ($this->update !== null) {
            return $this->update->updateId;
        }

        try {
            return Extrasense::update()->updateId;
        } catch (UpdateNotFoundInCurrentContextException) {
            return null;
        }
    }

    private function syncUserWithUpdateId(?int $updateId): void
    {
        if ($this->tgUserUpdateId !== $updateId) {
            $this->tgUser = null;
            $this->tgUserUpdateId = $updateId;
        }
    }

    public function id(): int|string|null
    {
        return $this->user()?->getAuthIdentifier();
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function guest(): bool
    {
        return ! $this->check();
    }

    public function hasUser(): bool
    {
        $this->syncUserWithUpdateId($this->resolveUpdateId());

        return $this->tgUser !== null;
    }

    public function validate(array $credentials = []): bool
    {
        return false;
    }

    public function setUser(Authenticatable $user): static
    {
        $this->tgUser = $user;
        $this->tgUserUpdateId = $this->resolveUpdateId();

        return $this;
    }
}

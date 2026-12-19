<?php

declare(strict_types=1);

namespace Lowel\Telepath\Core\Router;

use Illuminate\Http\Request;
use Lowel\Telepath\Enums\UpdateTypeEnum;
use Phptg\BotApi\Type\Update\Update;

class RequestFactory
{
    public static function fromUpdate(UpdateTypeEnum $updateType, Update $update): Request
    {
        $text = UpdateTypeEnum::extractText($update, $updateType);

        if ($text !== null && str_starts_with($text, '/')) {
            $text = substr($text, 1);
        }

        return self::fromPayload($update, $updateType, $text);
    }

    public static function fromRaw(Update $update, UpdateTypeEnum $updateType, ?string $data = ''): Request
    {
        return self::fromPayload($update, $updateType, $data);
    }

    public static function fromPayload(Update $update, UpdateTypeEnum $updateType, ?string $payload = null): Request
    {
        $request = Request::create(
            uri: sprintf(
                'telepath/%s/%s',
                $updateType->value,
                rawurlencode($payload ?? '')
            ),
            method: 'POST',
            content: $update->getRaw() ?? '',
        );

        $request->headers->replace(request()->headers->all());
        $request->attributes->set('telepath.update', $update);

        return $request;
    }
}

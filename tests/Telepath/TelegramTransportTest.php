<?php

use Phptg\BotApi\TelegramBotApi;
use Phptg\BotApi\Transport\CurlTransport;
use Phptg\BotApi\Transport\TransportInterface;
use Psr\Log\LoggerInterface;

test('telegram bot api and transport are singletons', function (): void {
    expect(app(TelegramBotApi::class))->toBe(app(TelegramBotApi::class))
        ->and(app(TransportInterface::class))->toBe(app(TransportInterface::class));
});

test('api logger is disabled by default and opt-in through config', function (): void {
    $loggerProperty = new ReflectionProperty(TelegramBotApi::class, 'logger');
    $loggerProperty->setAccessible(true);

    $api = app(TelegramBotApi::class);
    expect($loggerProperty->getValue($api))->toBeNull();

    config()->set('telepath.log_api_calls', true);
    app()->forgetInstance(TelegramBotApi::class);

    $apiWithLogger = app(TelegramBotApi::class);
    expect($loggerProperty->getValue($apiWithLogger))->toBeInstanceOf(LoggerInterface::class);
});

test('curl transport receives configured timeouts', function (): void {
    if (! extension_loaded('curl')) {
        $this->markTestSkipped('ext-curl is not available.');
    }

    config()->set('telepath.http.timeout', 45);
    config()->set('telepath.http.download_timeout', 90);
    config()->set('telepath.http.connect_timeout', 7);
    app()->forgetInstance(TransportInterface::class);

    $transport = app(TransportInterface::class);

    expect($transport)->toBeInstanceOf(CurlTransport::class);

    $timeout = new ReflectionProperty(CurlTransport::class, 'timeout');
    $downloadTimeout = new ReflectionProperty(CurlTransport::class, 'downloadFileTimeout');
    $extraOptions = new ReflectionProperty(CurlTransport::class, 'extraCurlOptions');

    expect($timeout->getValue($transport))->toBe(45)
        ->and($downloadTimeout->getValue($transport))->toBe(90)
        ->and($extraOptions->getValue($transport))->toHaveKey(CURLOPT_CONNECTTIMEOUT, 7);
});

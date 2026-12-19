<?php

declare(strict_types=1);

namespace Lowel\Telepath\Http\Middlewares\ErrorHandlers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Lowel\Telepath\Config\Profile;
use Lowel\Telepath\Facades\Extrasense;
use Lowel\Telepath\Facades\SpiritBox;
use Phptg\BotApi\Type\InputFile;
use Symfony\Component\VarDumper\Cloner\VarCloner;
use Symfony\Component\VarDumper\Dumper\HtmlDumper;

class ErrorReportMiddleware
{
    public function handle(Request $request, \Closure $next)
    {
        try {
            return $next($request);
        } catch (\Throwable $exception) {
            try {
                $profile = Extrasense::profile();

                if ($profile->chatIdFallback !== null) {
                    $this->addReportFallbackInTheChat($exception, $profile);
                }
            } catch (\Throwable $reportException) {
                Log::error('Failed to send Telegram error report', [
                    'exception' => $reportException,
                    'original_exception' => $exception,
                ]);
            }

            throw $exception;
        }
    }

    private function addReportFallbackInTheChat(\Throwable $exception, Profile $profile): void
    {
        $update = Extrasense::update();
        $cacheKey = sprintf(
            'telepath.error_report.%d.%s',
            $update->updateId,
            hash('sha256', $exception::class.'|'.$exception->getMessage())
        );

        if (! Cache::store(config('telepath.store'))->add($cacheKey, true, now()->addMinute())) {
            return;
        }

        $cloner = new VarCloner;
        $cloner->setMaxItems(200);
        $cloner->setMaxString(2000);

        $dumper = new HtmlDumper;

        $stream = fopen('php://memory', 'r+');

        if ($stream === false) {
            return;
        }

        try {
            fwrite($stream, $dumper->dump($cloner->cloneVar($update), true));
            fwrite($stream, $dumper->dump($cloner->cloneVar($exception), true));
            fwrite($stream, $dumper->dump($cloner->cloneVar($this->telepathConfigWithoutSecrets()), true));

            rewind($stream);

            SpiritBox::sendDocument(
                new InputFile($stream, 'report_'.now()->format('Y-m-d_H-i-s').'.html'),
                chatId: $profile->chatIdFallback,
                parseMode: $profile->parseMode,
                caption: substr('Report by '.now()->toString()."\n\nMessage: {$exception->getMessage()}", 0, 1023)
            );
        } finally {
            fclose($stream);
        }
    }

    private function telepathConfigWithoutSecrets(): array
    {
        $config = config('telepath');

        data_set($config, 'hook.secret', '...');

        foreach ($config['profiles'] as $key => $profile) {
            data_set($config, "profiles.{$key}.token", '...');
        }

        return $config;
    }
}

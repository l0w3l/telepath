<?php

declare(strict_types=1);

namespace Lowel\Telepath\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Lowel\Telepath\Core\LongPolling\LongPollingRunner;
use Lowel\Telepath\Core\Router\TelegramDispatcher;
use Lowel\Telepath\Facades\Extrasense;
use Phptg\BotApi\TelegramBotApi;
use Throwable;

class RunCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'telepath:run';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Start up telegram long-pool process';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $telegramBotApi = app()->make(TelegramBotApi::class);
        $dispatcher = app()->make(TelegramDispatcher::class);
        $profile = Extrasense::profile();

        $this->info('Start up telegram long-pool process...');

        config()->set('telepath.get_updates', true);

        $stopFlag = false;

        if (function_exists('pcntl_async_signals') && function_exists('pcntl_signal')) {
            pcntl_async_signals(true);

            $interrupt = function () use (&$stopFlag): void {
                $this->error('Interrupted');

                $stopFlag = true;
            };

            pcntl_signal(SIGINT, $interrupt);

            if (defined('SIGTERM')) {
                pcntl_signal(SIGTERM, $interrupt);
            }
        }

        $runner = new LongPollingRunner(
            api: $telegramBotApi,
            dispatcher: $dispatcher,
            profile: $profile,
            cache: Cache::store(config('telepath.store')),
        );

        try {
            $runner->run(function () use (&$stopFlag): bool {
                if (function_exists('pcntl_signal_dispatch')) {
                    pcntl_signal_dispatch();
                }

                return $stopFlag;
            });
        } catch (Throwable $exception) {
            Log::error('Telegram long polling stopped after repeated errors', ['exception' => $exception]);

            $this->error('Telegram long polling stopped: '.$exception->getMessage());

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}

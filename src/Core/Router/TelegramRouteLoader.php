<?php

declare(strict_types=1);

namespace Lowel\Telepath\Core\Router;

use Illuminate\Container\Container;
use Lowel\Telepath\Http\Middlewares\ErrorHandlers\ErrorReportMiddleware;

final class TelegramRouteLoader
{
    private bool $loaded = false;

    public function __construct(
        private readonly Container $container,
    ) {}

    public function load(): void
    {
        if ($this->loaded) {
            return;
        }

        $this->loaded = true;

        $routes = config('telepath.routes');

        if (! is_string($routes) || ! is_file($routes)) {
            return;
        }

        $this->container->make(TelegramRouterInterface::class)->group(
            ['middleware' => [ErrorReportMiddleware::class]],
            static function () use ($routes): void {
                require $routes;
            }
        );
    }
}

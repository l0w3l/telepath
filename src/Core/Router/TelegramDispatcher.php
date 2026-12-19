<?php

declare(strict_types=1);

namespace Lowel\Telepath\Core\Router;

use Illuminate\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Pipeline\Pipeline;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Lowel\Telepath\Components\Context\Context;
use Lowel\Telepath\Enums\UpdateTypeEnum;
use Phptg\BotApi\Type\Update\Update;
use Symfony\Component\HttpFoundation\Response;
use WeakMap;

final readonly class TelegramDispatcher
{
    /**
     * @var WeakMap<TelegramRouteDefinition, array{source: array<int|string, mixed>, excluded: array<int|string, mixed>, resolved: array<int|string, mixed>}>
     */
    private WeakMap $middlewareCache;

    private ?TelegramRouteLoader $routeLoader;

    public function __construct(
        private Container $container,
        private Context $context,
        private TelegramRouteRegistry $registry,
        private TelegramRouteMatcher $matcher,
        private Router $router,
        ?TelegramRouteLoader $routeLoader = null,
    ) {
        $this->routeLoader = $routeLoader;
        $this->middlewareCache = new WeakMap;
    }

    public function dispatch(Update $update, ?UpdateTypeEnum $onlyType = null, ?string $payload = null, bool $manageContext = true): Response
    {
        $previousType = $manageContext ? null : $this->context->type();

        if ($manageContext) {
            $this->context->onBefore($update);
        }

        try {
            $routeLoader = $this->routeLoader ?? $this->container->make(TelegramRouteLoader::class);
            $routeLoader->load();

            $response = response(status: 200);

            foreach ($onlyType === null ? UpdateTypeEnum::resolve($update) : [$onlyType] as $updateType) {
                $this->context->setType($updateType);

                $response = $this->dispatchType($update, $updateType, $payload);
            }

            return $response;
        } finally {
            if ($manageContext) {
                $this->context->onAfter($update);
            } elseif ($previousType !== null) {
                $this->context->setType($previousType);
            }
        }
    }

    private function dispatchType(Update $update, UpdateTypeEnum $updateType, ?string $payload = null): Response
    {
        if ($this->registry->forType($updateType) === []) {
            return response(status: 200);
        }

        $payload ??= $this->extractPayload($update, $updateType);
        $request = RequestFactory::fromPayload($update, $updateType, $payload);
        $definition = $this->matcher->match($this->registry, $updateType, $request);

        if ($definition === null) {
            return response(status: 200);
        }

        $route = $definition->route();

        if ($route === null) {
            return response(status: 200);
        }

        $route->setContainer($this->container)->setRouter($this->router);
        $route->bind($request);
        $request->setRouteResolver(static fn () => $route);

        $originalRequest = $this->container->make('request');
        $this->container->instance('request', $request);

        try {
            $result = (new Pipeline($this->container))
                ->send($request)
                ->through($this->middlewareFor($definition, $route))
                ->then(static fn (Request $request): mixed => $route->run());
        } finally {
            $this->container->instance('request', $originalRequest);
        }

        return $result instanceof Response ? $result : response(status: 200);
    }

    private function extractPayload(Update $update, UpdateTypeEnum $updateType): ?string
    {
        $payload = UpdateTypeEnum::extractText($update, $updateType);

        if ($payload !== null && str_starts_with($payload, '/')) {
            return substr($payload, 1);
        }

        return $payload;
    }

    /**
     * @return array<int|string, mixed>
     */
    private function middlewareFor(TelegramRouteDefinition $definition, Route $route): array
    {
        $source = [
            ...$definition->middleware(),
            ...$route->gatherMiddleware(),
        ];
        $excluded = $route->excludedMiddleware();

        $cached = $this->middlewareCache[$definition] ?? null;

        if (
            $cached !== null
            && $cached['source'] === $source
            && $cached['excluded'] === $excluded
        ) {
            return $cached['resolved'];
        }

        $resolved = $this->router->resolveMiddleware($source, $excluded);

        $this->middlewareCache[$definition] = [
            'source' => $source,
            'excluded' => $excluded,
            'resolved' => $resolved,
        ];

        return $resolved;
    }
}

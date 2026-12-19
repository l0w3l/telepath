<?php

use Illuminate\Http\Request;
use Lowel\Telepath\Core\Router\RequestFactory;
use Lowel\Telepath\Core\Router\TelegramRouteFactory;
use Lowel\Telepath\Core\Router\TelegramRouteLoader;
use Lowel\Telepath\Core\Router\TelegramRouteMatcher;
use Lowel\Telepath\Core\Router\TelegramRouteRegistry;
use Lowel\Telepath\Enums\UpdateTypeEnum;
use Lowel\Telepath\Facades\Telepath;
use Phptg\BotApi\Type\Update\Update;

class RoutingPerformanceTestMiddlewareOrder
{
    /**
     * @var list<string>
     */
    public static array $order = [];
}

class RoutingPerformanceTestGroupMiddleware
{
    public function handle($request, Closure $next)
    {
        RoutingPerformanceTestMiddlewareOrder::$order[] = 'group-before';

        $response = $next($request);

        RoutingPerformanceTestMiddlewareOrder::$order[] = 'group-after';

        return $response;
    }
}

class RoutingPerformanceTestRouteMiddleware
{
    public function handle($request, Closure $next)
    {
        RoutingPerformanceTestMiddlewareOrder::$order[] = 'route-before';

        $response = $next($request);

        RoutingPerformanceTestMiddlewareOrder::$order[] = 'route-after';

        return $response;
    }
}

class RoutingPerformanceTestAliasMiddleware
{
    public function handle($request, Closure $next, string $label)
    {
        RoutingPerformanceTestMiddlewareOrder::$order[] = $label;

        return $next($request);
    }
}

class RoutingPerformanceTestLazyState
{
    /**
     * @var list<string>
     */
    public static array $hits = [];
}

test('registry indexes routes by update type in registration order and clears index', function (): void {
    $registry = new TelegramRouteRegistry;
    $handler = static fn (): null => null;

    $firstMessage = $registry->register(UpdateTypeEnum::MESSAGE, $handler, 'first');
    $callback = $registry->register(UpdateTypeEnum::CALLBACK_QUERY, $handler, 'callback');
    $secondMessage = $registry->register(UpdateTypeEnum::MESSAGE, $handler, 'second');

    expect($registry->forType(UpdateTypeEnum::MESSAGE))->toBe([$firstMessage, $secondMessage])
        ->and($registry->forType(UpdateTypeEnum::CALLBACK_QUERY))->toBe([$callback])
        ->and($registry->forType(UpdateTypeEnum::POLL))->toBe([])
        ->and($registry->count())->toBe(3)
        ->and($registry->all())->toBe([$firstMessage, $callback, $secondMessage]);

    $registry->clear();

    expect($registry->forType(UpdateTypeEnum::MESSAGE))->toBe([])
        ->and($registry->forType(UpdateTypeEnum::CALLBACK_QUERY))->toBe([])
        ->and($registry->all())->toBe([])
        ->and($registry->count())->toBe(0);
});

test('matcher only considers routes of the requested update type and returns the first match', function (): void {
    $registry = new TelegramRouteRegistry;
    $factory = new TelegramRouteFactory;
    $handler = static fn (): null => null;

    $callback = $registry->register(UpdateTypeEnum::CALLBACK_QUERY, $handler, 'same')
        ->setRoute($factory->make(UpdateTypeEnum::CALLBACK_QUERY, $handler, 'same'));

    $firstMessage = $registry->register(UpdateTypeEnum::MESSAGE, $handler, 'same')
        ->setRoute($factory->make(UpdateTypeEnum::MESSAGE, $handler, 'same'));

    $secondMessage = $registry->register(UpdateTypeEnum::MESSAGE, $handler, 'same')
        ->setRoute($factory->make(UpdateTypeEnum::MESSAGE, $handler, 'same'));

    $this->updatesMockBuilder->addMessage('same');
    $update = $this->updatesMockBuilder->getUpdates()[0];
    $request = RequestFactory::fromPayload($update, UpdateTypeEnum::MESSAGE, 'same');

    $matched = (new TelegramRouteMatcher)->match($registry, UpdateTypeEnum::MESSAGE, $request);

    expect($matched)->toBe($firstMessage)
        ->and($matched)->not->toBe($secondMessage)
        ->and($matched)->not->toBe($callback)
        ->and((new TelegramRouteMatcher)->match($registry, UpdateTypeEnum::POLL, $request))->toBeNull();
});

test('resolved middleware cache keeps order aliases and arguments across dispatches', function (): void {
    RoutingPerformanceTestMiddlewareOrder::$order = [];
    app('router')->aliasMiddleware('routing-performance', RoutingPerformanceTestAliasMiddleware::class);

    $this->updatesMockBuilder->addMessage('cached')->addMessage('cached');

    $this->withinTelegramRoutes(function (): void {
        Telepath::group(['middleware' => ['routing-performance:group']], function (): void {
            Telepath::onMessage(function (): void {
                RoutingPerformanceTestMiddlewareOrder::$order[] = 'handler';
            }, 'cached')->middleware(['routing-performance:route']);
        });
    });

    $this->dispatchTelegramUpdates();

    expect(RoutingPerformanceTestMiddlewareOrder::$order)->toBe([
        'group',
        'route',
        'handler',
        'group',
        'route',
        'handler',
    ]);
});

test('middleware cache is invalidated when route exclusions change', function (): void {
    RoutingPerformanceTestMiddlewareOrder::$order = [];
    $route = null;
    $this->updatesMockBuilder->addMessage('cached');

    $this->withinTelegramRoutes(function () use (&$route): void {
        $route = Telepath::onMessage(function (): void {
            RoutingPerformanceTestMiddlewareOrder::$order[] = 'handler';
        }, 'cached')->middleware([
            RoutingPerformanceTestGroupMiddleware::class,
            RoutingPerformanceTestRouteMiddleware::class,
        ]);
    });

    $update = $this->updatesMockBuilder->getUpdates()[0];
    $this->dispatchTelegramUpdate($update);

    $route->withoutMiddleware(RoutingPerformanceTestGroupMiddleware::class);
    $this->dispatchTelegramUpdate($update);

    expect(RoutingPerformanceTestMiddlewareOrder::$order)->toBe([
        'group-before',
        'route-before',
        'handler',
        'route-after',
        'group-after',
        'route-before',
        'handler',
        'route-after',
    ]);
});

test('route loader no-ops when configured route file does not exist', function (): void {
    config()->set('telepath.routes', sys_get_temp_dir().'/telepath-missing-routes-'.uniqid().'.php');

    $registry = app(TelegramRouteRegistry::class);
    $registry->clear();

    (new TelegramRouteLoader(app()))->load();

    expect($registry->count())->toBe(0);
});

test('route loader loads a configured route file once via the telegram router', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'telepath_routes_');
    expect($path)->not->toBeFalse();

    file_put_contents($path, <<<'PHP'
<?php

use Lowel\Telepath\Facades\Telepath;

Telepath::onMessage(static function (): void {}, 'loaded');
PHP);

    config()->set('telepath.routes', $path);

    $registry = app(TelegramRouteRegistry::class);
    $registry->clear();

    try {
        $loader = new TelegramRouteLoader(app());

        $loader->load();
        $loader->load();

        expect($registry->count())->toBe(1)
            ->and($registry->forType(UpdateTypeEnum::MESSAGE))->toHaveCount(1);
    } finally {
        @unlink($path);
    }
});

test('dispatcher lazily loads routes and does not duplicate them on repeated dispatches', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'telepath_routes_');
    expect($path)->not->toBeFalse();

    file_put_contents($path, <<<'PHP'
<?php

use Lowel\Telepath\Facades\Telepath;

Telepath::onMessage(static function (): void {
    \RoutingPerformanceTestLazyState::$hits[] = 'lazy';
}, 'lazy');
PHP);

    config()->set('telepath.routes', $path);
    RoutingPerformanceTestLazyState::$hits = [];
    $this->updatesMockBuilder->addMessage('lazy');

    try {
        $this->dispatchTelegramUpdates();

        expect(RoutingPerformanceTestLazyState::$hits)->toBe(['lazy'])
            ->and(app(TelegramRouteRegistry::class)->count())->toBe(1);

        $this->dispatchTelegramUpdates();

        expect(RoutingPerformanceTestLazyState::$hits)->toBe(['lazy', 'lazy'])
            ->and(app(TelegramRouteRegistry::class)->count())->toBe(1);
    } finally {
        @unlink($path);
    }
});

test('lazy route loading keeps manually registered routes intact', function (): void {
    $path = tempnam(sys_get_temp_dir(), 'telepath_routes_');
    expect($path)->not->toBeFalse();

    file_put_contents($path, <<<'PHP'
<?php

use Lowel\Telepath\Facades\Telepath;

Telepath::onMessage(static function (): void {
    \RoutingPerformanceTestLazyState::$hits[] = 'file';
}, 'from-file');
PHP);

    config()->set('telepath.routes', $path);
    RoutingPerformanceTestLazyState::$hits = [];
    $this->updatesMockBuilder->addMessage('manual')->addMessage('from-file');

    try {
        $this->withinTelegramRoutes(function (): void {
            Telepath::onMessage(function (): void {
                RoutingPerformanceTestLazyState::$hits[] = 'manual';
            }, 'manual');
        });

        $this->dispatchTelegramUpdates();

        expect(RoutingPerformanceTestLazyState::$hits)->toBe(['manual', 'file'])
            ->and(app(TelegramRouteRegistry::class)->count())->toBe(2);
    } finally {
        @unlink($path);
    }
});

test('update type resolution preserves enum order for multiple populated fields', function (): void {
    $this->updatesMockBuilder
        ->addMessage('hello')
        ->addCallbackQuery('data');

    $updates = $this->updatesMockBuilder->getUpdates();

    $update = new Update(
        updateId: 42,
        message: $updates[0]->message,
        callbackQuery: $updates[1]->callbackQuery,
    );

    expect(UpdateTypeEnum::resolve($update))->toBe([
        UpdateTypeEnum::MESSAGE,
        UpdateTypeEnum::CALLBACK_QUERY,
    ])->and($update)->toBeInstanceOf(Update::class);
});

test('request factory decodes spaces plus signs and preserves raw content', function (): void {
    $this->updatesMockBuilder->addMessage('hello world+plus');

    $update = $this->updatesMockBuilder->getUpdates()[0];
    $request = RequestFactory::fromPayload($update, UpdateTypeEnum::MESSAGE, 'hello world+plus');

    expect($request->decodedPath())->toBe('telepath/message/hello world+plus')
        ->and($request->getContent())->toBe($update->getRaw())
        ->and($request)->toBeInstanceOf(Request::class)
        ->and($request->attributes->get('telepath.update'))->toBe($update);
});

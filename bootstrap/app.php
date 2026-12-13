<?php

use App\Http\Middleware\AttachCorrelationId;
use App\Http\Middleware\AuditImpersonation;
use App\Http\Middleware\Authenticate;
use App\Http\Middleware\RedirectIfAuthenticated;
use App\Http\Middleware\TrustProxies as TrustedProxyMiddleware;
use App\Providers\QueueCorrelationServiceProvider;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withProviders([
        QueueCorrelationServiceProvider::class,
    ])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AttachCorrelationId::class);

        $middleware->replace(
            \Illuminate\Http\Middleware\TrustProxies::class,
            TrustedProxyMiddleware::class,
        );

        $middleware->trustProxies(
            at: TrustedProxyMiddleware::configuredProxies(),
            headers: Request::HEADER_X_FORWARDED_FOR |
                Request::HEADER_X_FORWARDED_HOST |
                Request::HEADER_X_FORWARDED_PORT |
                Request::HEADER_X_FORWARDED_PROTO
        );

        $appUrlHost = parse_url((string) env('APP_URL', ''), PHP_URL_HOST);

        $trustedHosts = array_values(array_filter(array_map(
            'trim',
            array_merge(
                ['127.0.0.1', 'localhost', 'web'],
                is_string($appUrlHost) && $appUrlHost !== '' ? [$appUrlHost] : [],
                explode(',', (string) env('TRUSTED_HOSTS', '')),
            )
        )));

        $middleware->trustHosts(
            at: array_map(
                static fn (string $host): string => '^'.preg_quote($host, '/').'$',
                $trustedHosts
            ),
            subdomains: true,
        );

        $middleware->api(append: ['throttle:api']);

        $middleware->web(append: [AuditImpersonation::class]);

        $middleware->alias([
            'auth' => Authenticate::class,
            'guest' => RedirectIfAuthenticated::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

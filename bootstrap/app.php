<?php

use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\EnsureUserIsActive;
use App\Services\AuditLogService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            EnsureUserIsActive::class,
        ]);

        $middleware->alias([
            'active' => EnsureUserIsActive::class,
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            try {
                $target = null;
                $route = $request->route();
                if ($route) {
                    foreach ($route->parameters() as $param) {
                        if ($param instanceof Model) {
                            $target = $param;
                            break;
                        }
                    }
                }

                app(AuditLogService::class)->record(
                    action: 'ACCESS_DENIED',
                    target: $target,
                    new: [
                        'route' => $route?->getName(),
                        'method' => $request->method(),
                        'url' => $request->fullUrl(),
                        'message' => $e->getMessage(),
                    ],
                );
            } catch (Throwable) {
                // Never mask the 403 response if audit logging fails unexpectedly.
            }

            return null;
        });
    })->create();

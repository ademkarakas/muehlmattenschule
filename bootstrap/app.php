<?php

declare(strict_types=1);

use App\Http\Middleware\CheckSchoolMaintenanceMode;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LegacyRedirectMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: [
            LegacyRedirectMiddleware::class,
        ]);

        $middleware->web(append: [
            CheckSchoolMaintenanceMode::class,
            HandleInertiaRequests::class,
            SecurityHeadersMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request): ?Response {
            if ($exception->getStatusCode() !== 419) {
                return null;
            }

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Ihre Sitzung ist abgelaufen (120 Minuten Inaktivität oder abgelaufenes Sicherheitstoken). Bitte laden Sie die Seite neu und melden Sie sich erneut an.',
                ], 419);
            }

            return response()->view('errors.419', [
                'exception' => $exception,
                'isAdmin' => $request->is('admin', 'admin/*'),
            ], 419);
        });
    })->create();

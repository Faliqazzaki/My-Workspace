<?php

use App\Http\Middleware\EnsureAdminAuthenticated;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->alias([
            'admin.auth' => EnsureAdminAuthenticated::class,
        ]);

        $middleware->web(append: [
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $exception, $request) {
            if (app()->hasDebugModeEnabled()) {
                return null;
            }

            // Endpoint JSON tetap memakai respons JSON bawaan Laravel.
            $isInertia = (bool) $request->header('X-Inertia');

            if (! $isInertia && ($request->expectsJson() || $request->isJson())) {
                return null;
            }

            $status = match (true) {
                $exception instanceof TokenMismatchException => 419,
                $exception instanceof ThrottleRequestsException => 429,
                $exception instanceof HttpExceptionInterface => $exception->getStatusCode(),
                default => 500,
            };

            if (! in_array($status, [403, 404, 419, 429, 500, 503], true)) {
                return null;
            }

            $isAdmin = false;

            try {
                // Rute yang tidak cocok tidak menjalankan middleware web,
                // jadi sesi perlu dimulai dan dipasang ke guard di sini.
                $session = $request->hasSession()
                    ? $request->session()
                    : app('session')->driver();

                if (! $request->hasSession()) {
                    $session->start();
                    $request->setLaravelSession($session);
                }

                $guard = Auth::guard();

                if (method_exists($guard, 'setSession')) {
                    $guard->setSession($session);
                }

                $isAdmin = $guard->check() && $guard->user()?->is_admin === true;
            } catch (Throwable) {
                // Tetap pakai '/' bila sesi tidak tersedia.
            }

            $response = Inertia::render('error', [
                'status' => $status,
                // Tamu tetap dikirim ke '/', yang mengalihkan admin ke '/admin'.
                'homeUrl' => $isAdmin ? '/admin' : '/',
            ])->toResponse($request);

            return $response->setStatusCode($status);
        });
    })->create();

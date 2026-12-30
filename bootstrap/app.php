<?php

use App\Http\Middleware\AdminAuthMiddleware;
use App\Http\Middleware\EnsureTenantSubscribed;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\AuthenticationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Route;






return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
          then: function () {
            Route::middleware('web')
                ->group(base_path('routes/admin.php'));
            // require base_path('routes/admin.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
       $middleware->alias([
          "admin-auth" => AdminAuthMiddleware::class,
          "locale" => SetLocale::class,
          "subscribed" => EnsureTenantSubscribed::class
       ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // The session expired while the page was open and the person pressed "Log out":
        // they are already logged out, so take them to the login page of their own area
        // instead of showing "419 Page Expired".
        // (Laravel turns the expired-token error into an HttpException with status 419 before this runs.)
        $exceptions->render(function (HttpException $e, \Illuminate\Http\Request $request) {
            if ($e->getStatusCode() !== 419) {
                return null;
            }

            if ($request->isMethod('post') && $request->routeIs('admin.logout')) {
                return redirect()->route('admin.login');
            }

            if ($request->isMethod('post') && $request->routeIs('logout')) {
                return redirect()->route('login');
            }
        });
    })->create();

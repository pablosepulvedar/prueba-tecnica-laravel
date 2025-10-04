<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->app->resolving(\Illuminate\Contracts\Debug\ExceptionHandler::class, function ($handler) {
            $handler->renderable(function (AuthenticationException $e, Request $request) {
                if ($request->is('api/*')) {
                    return response()->json([
                        'error' => 'No estás autenticado o el token es inválido'
                    ], 401);
                }
            });
        });
    }

    public function register(): void
    {
        //
    }
}


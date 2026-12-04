<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Windows: `php artisan serve` no pasa TEMP/TMP al servidor y PHP no puede crear
        // los archivos temporales de las subidas ("unable to create a temporary file").
        if (PHP_OS_FAMILY === 'Windows' && $this->app->runningInConsole()) {
            array_push(ServeCommand::$passthroughVariables, 'TEMP', 'TMP');
        }
    }

    public function boot(): void
    {
        // Máximo 5 intentos de ingreso por minuto para el mismo correo desde la misma IP.
        RateLimiter::for('login', function (Request $request) {
            $key = mb_strtolower((string) $request->input('email')).'|'.$request->ip();

            return Limit::perMinute(5)->by($key)->response(fn () => response()->json([
                'message' => 'Demasiados intentos de ingreso. Espera un minuto e inténtalo de nuevo.',
            ], 429));
        });

        // Radicar: protege contra envíos repetidos (doble clic, reintentos) y abuso de subida de archivos.
        RateLimiter::for('inscriptions', function (Request $request) {
            return Limit::perMinute(5)->by((string) $request->user()?->id)->response(fn () => response()->json([
                'message' => 'Demasiados intentos de radicación. Espera un minuto e inténtalo de nuevo.',
            ], 429));
        });
    }
}

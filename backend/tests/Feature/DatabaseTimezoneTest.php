<?php

namespace Tests\Feature;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Las columnas timestamptz reciben la hora de la aplicación sin desfase. Si la sesión de PostgreSQL estuviera en UTC
 * (como en Neon), esas horas quedarían corridas 5 horas. La conexión debe fijar la zona horaria de la aplicación.
 * Sin RefreshDatabase: la prueba reconecta y no escribe en tablas.
 */
class DatabaseTimezoneTest extends TestCase
{
    public function test_connection_uses_app_timezone_even_if_the_server_default_is_utc(): void
    {
        // Simula un servidor en UTC: la sesión empieza en UTC y Laravel debe corregirla al conectar.
        DB::statement("SET TIME ZONE 'UTC'");
        DB::purge('pgsql');

        $this->assertSame(config('app.timezone'), DB::selectOne('SHOW TIMEZONE')->TimeZone);

        // Una hora local guardada como timestamptz conserva el instante real.
        $local = Carbon::parse('2026-12-05 15:41:27', 'America/Bogota');
        $stored = DB::selectOne('SELECT ?::timestamptz AT TIME ZONE ? AS utc', [$local->format('Y-m-d H:i:s'), 'UTC'])->utc;

        $this->assertSame('2026-12-05 20:41:27', $stored);
    }
}

<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /**
     * Las secuencias de PostgreSQL no se deshacen con la transacción de cada prueba:
     * se deja el consecutivo como lo deja el seeder (próximo radicado OG-2026-0159).
     */
    protected function resetRadicadoSequence(): void
    {
        DB::statement("SELECT setval('inscription_request_number_seq', 158, true)");
    }
}

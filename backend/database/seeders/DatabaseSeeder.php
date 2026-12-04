<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Carga los mismos datos de prueba que usa el frontend en modo simulado. */
    public function run(): void
    {
        $this->call([
            CatalogSeeder::class,
            UserSeeder::class,
            InscriptionRequestSeeder::class,
        ]);
    }
}

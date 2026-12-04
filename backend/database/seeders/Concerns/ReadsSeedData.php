<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

/** Lee los JSON de database/seeders/data (copiados de src/simulados del frontend). */
trait ReadsSeedData
{
    protected function seedData(string $file): array
    {
        $path = database_path("seeders/data/{$file}.json");

        if (! is_file($path)) {
            throw new RuntimeException("No existe el archivo de datos {$path}");
        }

        return json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }
}

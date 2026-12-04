<?php

namespace Database\Seeders;

use App\Models\User;
use Database\Seeders\Concerns\ReadsSeedData;
use Illuminate\Database\Seeder;

/**
 * Cuentas de demostración (las mismas del README del frontend).
 * Solo para desarrollo: en producción las cuentas se crean de otra forma.
 */
class UserSeeder extends Seeder
{
    use ReadsSeedData;

    public function run(): void
    {
        foreach ($this->seedData('usuarios') as $u) {
            User::updateOrCreate(['email' => $u['email']], [
                'name' => $u['name'],
                'password' => $u['password'], // el cast "hashed" la cifra
                'role' => $u['role'],
                'position' => $u['position'] ?? null,
                'student_id' => $u['studentId'] ?? null,
            ]);
        }
    }
}

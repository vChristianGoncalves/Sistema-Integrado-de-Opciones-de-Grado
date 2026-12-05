<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Lo usa el arranque del contenedor (docker/start.sh): carga los datos de demostración la primera vez y no
// vuelve a tocarlos en los siguientes arranques, para no borrar lo que se haya radicado.
Artisan::command('app:seed-demo', function () {
    if (User::query()->exists()) {
        $this->info('La base ya tiene datos: no se cargan los de demostración.');

        return;
    }

    $this->call('db:seed', ['--force' => true]);
})->purpose('Carga los datos de demostración solo si la base está vacía');

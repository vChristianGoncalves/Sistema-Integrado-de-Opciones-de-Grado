<?php

namespace App\Services;

use Illuminate\Support\Carbon;

/**
 * Convocatoria vigente (config/convocatoria.php): si está abierta y cómo se muestra la fecha límite.
 * La usan GET /api/convocatoria y la regla de fecha límite al radicar, para que no se contradigan.
 */
class Convocatoria
{
    /** Último instante para radicar (fin del día en la zona horaria de la app), o null si no hay límite. */
    public function deadline(): ?Carbon
    {
        $deadline = config('convocatoria.deadline');

        return $deadline ? Carbon::parse($deadline)->endOfDay() : null;
    }

    public function isOpen(): bool
    {
        $deadline = $this->deadline();

        return $deadline === null || Carbon::now()->lessThanOrEqualTo($deadline);
    }

    /** "13 de febrero de 2027". */
    public function deadlineText(): ?string
    {
        return $this->deadline()?->locale('es')->translatedFormat('j \d\e F \d\e Y');
    }

    /** Forma que espera el frontend (camelCase). */
    public function toArray(): array
    {
        return [
            'title' => config('convocatoria.title'),
            'periods' => config('convocatoria.periods'),
            'deadline' => $this->deadline()?->toDateString(),
            'deadlineText' => $this->deadlineText(),
            'open' => $this->isOpen(),
            'note' => config('convocatoria.note'),
        ];
    }
}

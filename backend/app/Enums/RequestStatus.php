<?php

namespace App\Enums;

/**
 * Estados de una solicitud de opción de grado (mismos valores que src/utilidades/estados.js).
 */
enum RequestStatus: string
{
    case Pending = 'pendiente';      // Preinscrita
    case InReview = 'en_revision';   // En validación (bases remitidas al programa)
    case Returned = 'devuelta';      // Requiere ajustes
    case Approved = 'aprobada';      // Aprobada y docente asignado
    case Rejected = 'rechazada';     // No cumple

    /** Estados que cuentan como "opción de grado activa" (Res. 617/2024, art. 25). */
    public const ACTIVE = [self::Pending, self::InReview, self::Approved];

    /** Estados que todavía requieren gestión de la coordinación. */
    public const OPEN = [self::Pending, self::InReview];

    /** Transiciones permitidas desde cada estado. */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::InReview, self::Returned, self::Rejected],
            self::InReview => [self::Approved, self::Returned, self::Rejected],
            self::Returned => [self::Pending],
            self::Approved, self::Rejected => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isActive(): bool
    {
        return in_array($this, self::ACTIVE, true);
    }

    /** Texto que se registra en el historial al llegar a este estado. */
    public function historyAction(): string
    {
        return match ($this) {
            self::Pending => 'Preinscripción radicada',
            self::InReview => 'Bases remitidas al programa para aval académico y financiero',
            self::Approved => 'Aprobada y docente asignado',
            self::Rejected => 'No cumple requisitos',
            self::Returned => 'Se solicitaron ajustes',
        };
    }

    /** @return list<string> */
    public static function values(array $cases): array
    {
        return array_map(fn (self $s) => $s->value, $cases);
    }
}

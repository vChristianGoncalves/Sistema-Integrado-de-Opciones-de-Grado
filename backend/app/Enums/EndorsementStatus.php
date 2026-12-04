<?php

namespace App\Enums;

/** Aval académico (programa) y aval financiero (sello financiero). */
enum EndorsementStatus: string
{
    case Pending = 'pendiente';
    case Approved = 'aprobado';
    case NotApproved = 'no_aprobado';

    /** Estado equivalente del requisito REQ-AVAL-* asociado. */
    public function requirementStatus(): string
    {
        return match ($this) {
            self::Pending => 'pendiente',
            self::Approved => 'cumple',
            self::NotApproved => 'no_cumple',
        };
    }
}

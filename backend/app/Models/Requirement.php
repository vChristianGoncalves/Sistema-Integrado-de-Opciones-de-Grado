<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Requisito de una modalidad. Los de tipo "auto" tienen una regla { field, op, value }
 * que se evalúa contra el perfil del estudiante; los "manual" los valida la coordinación.
 */
#[Fillable(['id', 'name', 'description', 'source', 'type', 'mandatory', 'unit', 'expected', 'rule'])]
class Requirement extends Model
{
    /** Ids de los requisitos que se actualizan al registrar los avales. */
    public const ACADEMIC_ENDORSEMENT = 'REQ-AVAL-ACADEMICO';

    public const FINANCIAL_ENDORSEMENT = 'REQ-AVAL-FINANCIERO';

    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'mandatory' => 'boolean',
            'rule' => 'array',
        ];
    }
}

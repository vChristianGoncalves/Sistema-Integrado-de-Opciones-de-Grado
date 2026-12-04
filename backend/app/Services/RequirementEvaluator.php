<?php

namespace App\Services;

use App\Models\Requirement;
use App\Models\Student;

/**
 * Evalúa requisitos contra el perfil académico guardado en la base de datos.
 * Es la misma lógica que src/utilidades/requisitos.js; aquí es la que cuenta,
 * porque el navegador se puede manipular.
 */
class RequirementEvaluator
{
    public const MET = 'cumple';

    public const NOT_MET = 'no_cumple';

    public const PENDING = 'pendiente';

    /** @return 'cumple'|'no_cumple'|'pendiente' */
    public function evaluate(Requirement $requirement, Student $student): string
    {
        if ($requirement->type === 'manual' || empty($requirement->rule)) {
            return self::PENDING; // lo valida la coordinación después de la inscripción
        }

        ['field' => $field, 'op' => $op, 'value' => $expected] = $requirement->rule;
        $actual = $student->ruleProfile()[$field] ?? null;

        return $this->compare($actual, $op, $expected) ? self::MET : self::NOT_MET;
    }

    private function compare(mixed $actual, string $op, mixed $expected): bool
    {
        if ($actual === null) {
            return false;
        }

        return match ($op) {
            '>=' => is_numeric($actual) && (float) $actual >= (float) $expected,
            '<=' => is_numeric($actual) && (float) $actual <= (float) $expected,
            '==' => $actual === $expected,
            'in' => is_array($expected) && in_array($actual, $expected, true),
            default => false, // operador desconocido: nunca se da por cumplido
        };
    }
}

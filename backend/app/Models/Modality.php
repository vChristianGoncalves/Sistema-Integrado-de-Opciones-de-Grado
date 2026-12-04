<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/** Modalidad de opción de grado investigativa (Res. 617/2024, arts. 26 y 27). */
#[Fillable([
    'id', 'code', 'name', 'short_name', 'description', 'icon', 'duration', 'members', 'legal_basis',
    'levels', 'exclude_faculties', 'slots', 'slots_taken', 'fields', 'documents', 'final_requirements', 'active', 'sort_order',
])]
class Modality extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'levels' => 'array',
            'exclude_faculties' => 'array',
            'fields' => 'array',
            'documents' => 'array',
            'final_requirements' => 'array',
            'slots' => 'integer',
            'slots_taken' => 'integer',
            'active' => 'boolean',
        ];
    }

    public function requirements(): BelongsToMany
    {
        return $this->belongsToMany(Requirement::class)
            ->withPivot('position')
            ->orderByPivot('position');
    }

    /** Disponible para el nivel y la facultad del estudiante (misma regla que el frontend). */
    public function isAvailableFor(Student $student): bool
    {
        if ($this->levels && ! in_array($student->level, $this->levels, true)) {
            return false;
        }

        return ! in_array($student->faculty_code, $this->exclude_faculties ?? [], true);
    }

    public function hasFreeSlots(): bool
    {
        return $this->slots === null || $this->slots_taken < $this->slots;
    }
}

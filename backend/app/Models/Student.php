<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/** Perfil académico del estudiante (fuente: sistema académico / importación). */
#[Fillable([
    'id', 'code', 'document_type', 'document_number', 'full_name', 'email', 'phone',
    'faculty_code', 'faculty', 'program', 'level', 'study_mode', 'semester', 'gpa',
    'academic_progress', 'research_course', 'research_course_status', 'seedbed_periods', 'academic_period',
])]
class Student extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'gpa' => 'float',
            'semester' => 'integer',
            'academic_progress' => 'integer',
            'seedbed_periods' => 'integer',
        ];
    }

    public function user(): HasOne
    {
        return $this->hasOne(User::class);
    }

    public function inscriptionRequests(): HasMany
    {
        return $this->hasMany(InscriptionRequest::class);
    }

    /**
     * Perfil con los nombres de campo que usan las reglas de requisitos
     * (requirements.rule.field) y el frontend: academicProgress, gpa, researchCourseStatus…
     */
    public function ruleProfile(): array
    {
        return [
            'academicProgress' => $this->academic_progress,
            'gpa' => $this->gpa,
            'researchCourseStatus' => $this->research_course_status,
            'seedbedPeriods' => $this->seedbed_periods,
            'level' => $this->level,
            'facultyCode' => $this->faculty_code,
            'semester' => $this->semester,
        ];
    }
}

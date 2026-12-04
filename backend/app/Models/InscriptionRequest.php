<?php

namespace App\Models;

use App\Enums\EndorsementStatus;
use App\Enums\RequestStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Solicitud (preinscripción) a una opción de grado.
 * Guarda una copia de los datos del estudiante al radicar.
 */
#[Fillable([
    'id', 'radicado', 'student_id',
    'student_name', 'student_code', 'document_number', 'student_email', 'program', 'faculty_code', 'faculty',
    'study_mode', 'level', 'gpa', 'academic_progress', 'research_grade',
    'modality_id', 'period', 'course', 'nrc', 'academic_endorsement', 'financial_endorsement', 'advisor_id',
    'status', 'observations', 'submitted_at', 'created_at', 'updated_at',
    'terms_accepted_at', 'data_policy_accepted_at', 'submitted_ip',
])]
class InscriptionRequest extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected function casts(): array
    {
        return [
            'gpa' => 'float',
            'research_grade' => 'float',
            'academic_progress' => 'integer',
            'status' => RequestStatus::class,
            'academic_endorsement' => EndorsementStatus::class,
            'financial_endorsement' => EndorsementStatus::class,
            'submitted_at' => 'immutable_datetime',
            'terms_accepted_at' => 'immutable_datetime',
            'data_policy_accepted_at' => 'immutable_datetime',
        ];
    }

    // ---- Relaciones --------------------------------------------------------

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function modality(): BelongsTo
    {
        return $this->belongsTo(Modality::class);
    }

    public function advisor(): BelongsTo
    {
        return $this->belongsTo(Advisor::class);
    }

    public function details(): HasMany
    {
        return $this->hasMany(InscriptionRequestField::class)->orderBy('position');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(InscriptionRequestDocument::class)->orderBy('id');
    }

    public function requirementResults(): HasMany
    {
        return $this->hasMany(InscriptionRequestRequirement::class)->orderBy('position');
    }

    public function history(): HasMany
    {
        return $this->hasMany(InscriptionRequestHistory::class)->orderBy('created_at')->orderBy('id');
    }

    // ---- Scopes ------------------------------------------------------------

    public function scopeActive(Builder $query): void
    {
        $query->whereIn('status', RequestStatus::values(RequestStatus::ACTIVE));
    }

    /** Relaciones necesarias para serializar la solicitud completa. */
    public const FULL_RELATIONS = ['modality', 'advisor', 'details', 'documents', 'requirementResults', 'history'];
}

<?php

namespace App\Http\Resources;

use App\Models\InscriptionRequest;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin InscriptionRequest — forma de src/simulados/solicitudes.json.
 * Cargar antes las relaciones de InscriptionRequest::FULL_RELATIONS.
 */
class InscriptionRequestResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'radicado' => $this->radicado,
            'studentName' => $this->student_name,
            'studentCode' => $this->student_code,
            'documentNumber' => $this->document_number,
            'studentEmail' => $this->student_email,
            'program' => $this->program,
            'facultyCode' => $this->faculty_code,
            'faculty' => $this->faculty,
            'studyMode' => $this->study_mode,
            'level' => $this->level,
            'gpa' => $this->gpa,
            'academicProgress' => $this->academic_progress,
            'researchGrade' => $this->research_grade,
            'modalityId' => $this->modality_id,
            'modalityName' => $this->modality?->name,
            'period' => $this->period,
            'course' => $this->course,
            'nrc' => $this->nrc,
            'academicEndorsement' => $this->academic_endorsement->value,
            'financialEndorsement' => $this->financial_endorsement->value,
            // El frontend trabaja con el nombre del docente (lista desplegable de nombres).
            'advisor' => $this->advisor?->name,
            'status' => $this->status->value,
            'submittedAt' => $this->submitted_at?->toIso8601String(),
            'updatedAt' => $this->updated_at?->toIso8601String(),
            'details' => $this->details->map(fn ($d) => [
                'key' => $d->key,
                'label' => $d->label,
                'value' => $d->value,
            ]),
            'documents' => $this->documents->map(fn ($d) => [
                'id' => $d->id,
                'key' => $d->key,
                'label' => $d->label,
                'fileName' => $d->file_name,
                'size' => $d->size,
                'status' => $d->status,
                'downloadable' => $d->path !== null,
            ]),
            'requirements' => $this->requirementResults->map(fn ($r) => [
                'id' => $r->requirement_id,
                'name' => $r->name,
                'expected' => $r->expected,
                'status' => $r->status,
            ]),
            'history' => $this->history->map(fn ($h) => [
                'date' => $h->created_at?->toIso8601String(),
                'action' => $h->action,
                'by' => $h->performed_by,
                'comment' => $h->comment,
            ]),
            'observations' => $this->observations ?? '',
        ];
    }
}

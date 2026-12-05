<?php

namespace App\Http\Controllers\Api\Coordination;

use App\Enums\EndorsementStatus;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\InscriptionRequestResource;
use App\Models\InscriptionRequest;
use App\Models\InscriptionRequestDocument;
use App\Services\CoordinationWorkflow;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bandeja de la Coordinación de Investigación y Creación.
 *
 * GET   /coordinacion/solicitudes?status=&modality_id=&faculty=&period=&search=
 * GET   /coordinacion/solicitudes/{id}
 * PATCH /coordinacion/solicitudes/{id}/validacion  { academic_endorsement, financial_endorsement, advisor, course, nrc }
 * PATCH /coordinacion/solicitudes/{id}/estado      { status, comment }
 * GET   /coordinacion/solicitudes/{id}/documentos/{documento}
 */
class InscriptionRequestController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
            'modality_id' => ['nullable', 'string', 'max:20'],
            'faculty' => ['nullable', 'string', 'max:10'],
            'period' => ['nullable', 'string', 'max:10'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $requests = InscriptionRequest::query()
            ->with(InscriptionRequest::FULL_RELATIONS)
            ->when($filters['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->when($filters['modality_id'] ?? null, fn ($q, $v) => $q->where('modality_id', $v))
            ->when($filters['faculty'] ?? null, fn ($q, $v) => $q->where('faculty_code', $v))
            ->when($filters['period'] ?? null, fn ($q, $v) => $q->where('period', $v))
            ->when($filters['search'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($q) => $q
                    ->where('student_name', 'ilike', $like)
                    ->orWhere('student_code', 'ilike', $like)
                    ->orWhere('document_number', 'ilike', $like)
                    ->orWhere('radicado', 'ilike', $like));
            })
            ->latest('submitted_at')
            ->get();

        // TODO: paginar cuando el volumen lo requiera (el frontend hoy espera la lista completa).
        return InscriptionRequestResource::collection($requests);
    }

    public function show(InscriptionRequest $inscriptionRequest): InscriptionRequestResource
    {
        return new InscriptionRequestResource($inscriptionRequest->load(InscriptionRequest::FULL_RELATIONS));
    }

    public function updateValidation(Request $request, InscriptionRequest $inscriptionRequest, CoordinationWorkflow $workflow): InscriptionRequestResource
    {
        $data = $request->validate([
            'academic_endorsement' => ['required', Rule::enum(EndorsementStatus::class)],
            'financial_endorsement' => ['required', Rule::enum(EndorsementStatus::class)],
            'advisor' => ['nullable', 'string', 'max:255'],
            'course' => ['nullable', 'string', Rule::in(config('convocatoria.courses'))],
            'nrc' => ['nullable', 'string', 'regex:/^\d{1,10}$/'],
        ], [
            'nrc.regex' => 'El NRC debe tener solo números (máximo 10 dígitos).',
        ]);

        return new InscriptionRequestResource($workflow->updateValidation($inscriptionRequest, $data, $request->user()));
    }

    public function updateStatus(Request $request, InscriptionRequest $inscriptionRequest, CoordinationWorkflow $workflow): InscriptionRequestResource
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(RequestStatus::class)],
            'comment' => ['nullable', 'string', 'max:2000'],
        ], [
            'status.enum' => 'Estado no válido.',
        ]);

        return new InscriptionRequestResource($workflow->changeStatus(
            $inscriptionRequest,
            RequestStatus::from($data['status']),
            $data['comment'] ?? null,
            $request->user(),
        ));
    }

    public function downloadDocument(InscriptionRequest $inscriptionRequest, InscriptionRequestDocument $document): StreamedResponse
    {
        $disk = Storage::disk(config('convocatoria.documents_disk'));

        abort_if(
            $document->path === null || ! $disk->exists($document->path),
            404,
            'El archivo no está disponible en el servidor (las solicitudes de prueba no tienen archivos adjuntos).',
        );

        return $disk->download($document->path, $document->file_name);
    }
}

<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreInscriptionRequest;
use App\Services\InscriptionSubmission;
use Illuminate\Http\JsonResponse;

/**
 * POST /estudiantes/me/inscripciones (multipart/form-data)
 *   -> 201 { data: { id, radicado, status, submittedAt } }
 */
class InscriptionController extends Controller
{
    public function store(StoreInscriptionRequest $request, InscriptionSubmission $submission): JsonResponse
    {
        $user = $request->user();
        $student = $user->student;

        abort_if($student === null, 404, 'Tu cuenta no tiene un perfil académico asociado. Comunícate con la Coordinación de Investigación y Creación.');

        $documents = collect($request->file('documents', []))
            ->map(fn ($files) => is_array($files) ? array_values($files) : [$files])
            ->all();

        $created = $submission->submit(
            user: $user,
            student: $student,
            modality: $request->modality()->load('requirements'),
            fields: $request->fieldValues(),
            documents: $documents,
            observations: $request->validated('observations'),
            ip: $request->ip(),
        );

        return response()->json([
            'data' => [
                'id' => $created->id,
                'radicado' => $created->radicado,
                'status' => $created->status->value,
                'submittedAt' => $created->submitted_at->toIso8601String(),
            ],
        ], 201);
    }
}

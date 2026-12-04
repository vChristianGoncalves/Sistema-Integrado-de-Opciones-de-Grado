<?php

namespace App\Http\Controllers\Api\Student;

use App\Http\Controllers\Controller;
use App\Http\Resources\InscriptionRequestResource;
use App\Http\Resources\StudentProfileResource;
use App\Models\InscriptionRequest;
use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/**
 * Siempre trabaja con el estudiante de la sesión: nunca recibe un id por la URL.
 *
 * GET /estudiantes/me/perfil          -> perfil académico
 * GET /estudiantes/me/inscripciones   -> solicitudes del estudiante
 */
class ProfileController extends Controller
{
    public function show(Request $request): StudentProfileResource
    {
        return new StudentProfileResource($this->currentStudent($request));
    }

    public function inscriptions(Request $request): AnonymousResourceCollection
    {
        $student = $this->currentStudent($request);

        $requests = InscriptionRequest::query()
            ->where('student_code', $student->code)
            ->with(InscriptionRequest::FULL_RELATIONS)
            ->latest('submitted_at')
            ->get();

        return InscriptionRequestResource::collection($requests);
    }

    private function currentStudent(Request $request): Student
    {
        $student = $request->user()->student;

        abort_if($student === null, 404, 'Tu cuenta no tiene un perfil académico asociado. Comunícate con la Coordinación de Investigación y Creación.');

        return $student;
    }
}

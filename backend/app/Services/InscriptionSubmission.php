<?php

namespace App\Services;

use App\Enums\RequestStatus;
use App\Mail\InscriptionReceived;
use App\Models\InscriptionRequest;
use App\Models\Modality;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Radica una preinscripción. Repite en el servidor todas las reglas del asistente del frontend:
 *  1. Convocatoria abierta (fecha límite).
 *  2. Modalidad disponible para el nivel y la facultad del estudiante.
 *  3. Una sola opción de grado activa (Res. 617/2024, art. 25) → 409.
 *  4. Requisitos obligatorios automáticos cumplidos → 422.
 *  5. Cupos disponibles (con bloqueo de fila) → 409.
 *  6. Radicado consecutivo, copia del perfil, campos, soportes, requisitos e historial.
 */
class InscriptionSubmission
{
    public function __construct(private readonly RequirementEvaluator $evaluator) {}

    /**
     * @param  array<string,string>  $fields  valores de los campos de la modalidad
     * @param  array<string, UploadedFile[]>  $documents
     */
    public function submit(
        User $user,
        Student $student,
        Modality $modality,
        array $fields,
        array $documents,
        ?string $observations,
        ?string $ip = null,
    ): InscriptionRequest {
        $this->ensureCallIsOpen();
        $this->ensureModalityAvailable($modality, $student);
        $this->ensureNoActiveRequest($student);
        $requirementResults = $this->evaluateRequirements($modality, $student);

        $storedPaths = [];

        try {
            $created = DB::transaction(function () use ($user, $student, $modality, $fields, $documents, $observations, $ip, $requirementResults, &$storedPaths) {
                // Cupos: se bloquea la fila de la modalidad hasta terminar la transacción.
                $modality = Modality::whereKey($modality->id)->lockForUpdate()->first();
                if (! $modality->hasFreeSlots()) {
                    throw new ConflictHttpException("No hay cupos disponibles en la modalidad «{$modality->name}».");
                }
                if ($modality->slots !== null) {
                    $modality->increment('slots_taken');
                }

                $now = Carbon::now();
                $number = $this->nextNumber();
                $year = $now->year;

                $request = InscriptionRequest::create([
                    'id' => sprintf('%s-%d-%04d', config('convocatoria.request_prefix'), $year, $number),
                    'radicado' => sprintf('%s-%d-%04d', config('convocatoria.radicado_prefix'), $year, $number),
                    'student_id' => $student->id,
                    'student_name' => $student->full_name,
                    'student_code' => $student->code,
                    'document_number' => $student->document_number,
                    'student_email' => $student->email,
                    'program' => $student->program,
                    'faculty_code' => $student->faculty_code,
                    'faculty' => $student->faculty,
                    'study_mode' => $student->study_mode,
                    'level' => $student->level,
                    'gpa' => $student->gpa,
                    'academic_progress' => $student->academic_progress,
                    'modality_id' => $modality->id,
                    'period' => $student->academic_period,
                    'course' => $student->research_course,
                    'status' => RequestStatus::Pending,
                    'observations' => $observations ?? '',
                    'submitted_at' => $now,
                    'terms_accepted_at' => $now,
                    'data_policy_accepted_at' => $now,
                    'submitted_ip' => $ip,
                ]);

                $position = 0;
                foreach ($modality->fields as $field) {
                    if (isset($fields[$field['key']])) {
                        $request->details()->create([
                            'key' => $field['key'],
                            'label' => $field['label'],
                            'value' => $fields[$field['key']],
                            'position' => $position++,
                        ]);
                    }
                }

                foreach ($modality->documents as $definition) {
                    foreach ($documents[$definition['key']] ?? [] as $i => $file) {
                        $path = $this->storeFile($file, $request->radicado, $definition['key'], $i);
                        $storedPaths[] = $path;

                        $request->documents()->create([
                            'key' => $definition['key'],
                            'label' => $definition['label'],
                            'file_name' => $this->safeOriginalName($file),
                            'path' => $path,
                            'mime_type' => $file->getMimeType(),
                            'size' => $file->getSize(),
                            'status' => 'pendiente',
                        ]);
                    }
                }

                foreach ($requirementResults as $i => $result) {
                    $request->requirementResults()->create([...$result, 'position' => $i]);
                }

                $request->history()->create([
                    'user_id' => $user->id,
                    'action' => RequestStatus::Pending->historyAction(),
                    'performed_by' => $student->full_name,
                    'comment' => null,
                    'created_at' => $now,
                ]);

                return $request;
            });
        } catch (\Throwable $e) {
            // Si la transacción falló, los archivos guardados quedarían huérfanos.
            if ($storedPaths) {
                Storage::disk(config('convocatoria.documents_disk'))->delete($storedPaths);
            }

            // Dos envíos simultáneos del mismo estudiante: lo detiene el índice único parcial.
            if ($e instanceof UniqueConstraintViolationException) {
                $this->ensureNoActiveRequest($student);
            }

            throw $e;
        }

        $this->sendConfirmation($created);

        return $created;
    }

    /** Correo de confirmación por la cola. La radicación ya quedó hecha: si el correo falla, no se deshace. */
    private function sendConfirmation(InscriptionRequest $request): void
    {
        if (! $request->student_email) {
            return;
        }

        try {
            Mail::to($request->student_email, $request->student_name)->queue(new InscriptionReceived($request));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // ---- Reglas -----------------------------------------------------------------

    private function ensureCallIsOpen(): void
    {
        $convocatoria = app(Convocatoria::class);

        if (! $convocatoria->isOpen()) {
            throw ValidationException::withMessages([
                'modality_id' => 'La convocatoria de inscripción cerró el '.$convocatoria->deadlineText().'.',
            ]);
        }
    }

    private function ensureModalityAvailable(Modality $modality, Student $student): void
    {
        if (! $modality->isAvailableFor($student)) {
            throw ValidationException::withMessages([
                'modality_id' => "La modalidad «{$modality->name}» no está disponible para tu nivel de formación o tu facultad.",
            ]);
        }
    }

    private function ensureNoActiveRequest(Student $student): void
    {
        $active = InscriptionRequest::active()->where('student_code', $student->code)->first();

        if ($active) {
            throw new ConflictHttpException(
                "Ya tienes una inscripción registrada ({$active->radicado}). Solo se puede desarrollar una opción de grado."
            );
        }
    }

    /** @return list<array{requirement_id:string,name:string,expected:string,status:string}> */
    private function evaluateRequirements(Modality $modality, Student $student): array
    {
        $results = [];
        $failed = [];

        foreach ($modality->requirements as $requirement) {
            $status = $this->evaluator->evaluate($requirement, $student);
            if ($requirement->mandatory && $status === RequirementEvaluator::NOT_MET) {
                $failed[] = $requirement->name;
            }
            $results[] = [
                'requirement_id' => $requirement->id,
                'name' => $requirement->name,
                'expected' => $requirement->expected,
                'status' => $status,
            ];
        }

        if ($failed) {
            throw ValidationException::withMessages([
                'requirements' => 'No cumples con todos los requisitos obligatorios de esta modalidad ('
                    .implode(', ', $failed).'). Elige otra opción o comunícate con la Coordinación de Investigación y Creación.',
            ]);
        }

        return $results;
    }

    // ---- Utilidades ---------------------------------------------------------------

    private function nextNumber(): int
    {
        return (int) DB::selectOne("SELECT nextval('inscription_request_number_seq') AS n")->n;
    }

    private function storeFile(UploadedFile $file, string $radicado, string $key, int $index): string
    {
        // Nombre generado por el servidor: nunca se usa el nombre enviado por el navegador como ruta.
        $name = sprintf('%s-%d-%s.%s', $key, $index + 1, Str::random(8), $file->guessExtension() ?: $file->extension());

        $path = $file->storeAs("solicitudes/{$radicado}", $name, config('convocatoria.documents_disk'));
        if ($path === false) {
            throw new \RuntimeException('No fue posible guardar el archivo adjunto.');
        }

        return $path;
    }

    private function safeOriginalName(UploadedFile $file): string
    {
        $name = basename(str_replace('\\', '/', $file->getClientOriginalName()));

        return Str::limit($name, 200, '') ?: 'documento';
    }
}

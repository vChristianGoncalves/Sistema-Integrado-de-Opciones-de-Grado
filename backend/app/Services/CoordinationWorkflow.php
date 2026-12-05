<?php

namespace App\Services;

use App\Enums\EndorsementStatus;
use App\Enums\RequestStatus;
use App\Mail\InscriptionStatusChanged;
use App\Models\Advisor;
use App\Models\InscriptionRequest;
use App\Models\Modality;
use App\Models\Requirement;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

/**
 * Acciones de la Coordinación de Investigación y Creación sobre una solicitud.
 * Cada acción bloquea la fila de la solicitud para que dos personas no la cambien a la vez.
 */
class CoordinationWorkflow
{
    /**
     * Registra avales, docente asesor, asignatura y NRC (estructura de las bases de seguimiento).
     *
     * @param  array{academic_endorsement:string, financial_endorsement:string, advisor:?string, course:?string, nrc:?string}  $data
     */
    public function updateValidation(InscriptionRequest $request, array $data, User $by): InscriptionRequest
    {
        return DB::transaction(function () use ($request, $data, $by) {
            $request = InscriptionRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();

            if ($request->status === RequestStatus::Rejected) {
                throw new ConflictHttpException('No se puede modificar una solicitud marcada como "No cumple".');
            }

            $academic = EndorsementStatus::from($data['academic_endorsement']);
            $financial = EndorsementStatus::from($data['financial_endorsement']);
            $advisor = $this->findAdvisor($data['advisor'] ?? null);

            // Una solicitud aprobada debe seguir cumpliendo las condiciones de aprobación.
            if ($request->status === RequestStatus::Approved) {
                $this->ensureApprovable($academic, $financial, $advisor);
            }

            $changes = $this->describeChanges($request, $academic, $financial, $advisor, $data);

            $request->fill([
                'academic_endorsement' => $academic,
                'financial_endorsement' => $financial,
                'advisor_id' => $advisor?->id,
                'course' => $data['course'] ?? null,
                'nrc' => $data['nrc'] ?? null,
            ])->save();

            // Los avales se reflejan en los requisitos REQ-AVAL-ACADEMICO y REQ-AVAL-FINANCIERO.
            $request->requirementResults()->where('requirement_id', Requirement::ACADEMIC_ENDORSEMENT)
                ->update(['status' => $academic->requirementStatus()]);
            $request->requirementResults()->where('requirement_id', Requirement::FINANCIAL_ENDORSEMENT)
                ->update(['status' => $financial->requirementStatus()]);

            if ($changes) {
                $this->log($request, $by, 'Validación y asignación actualizadas', implode(' · ', $changes));
            }

            return $request->fresh(InscriptionRequest::FULL_RELATIONS);
        });
    }

    /** Cambia el estado respetando las transiciones permitidas (App\Enums\RequestStatus). */
    public function changeStatus(InscriptionRequest $request, RequestStatus $next, ?string $comment, User $by): InscriptionRequest
    {
        $updated = DB::transaction(function () use ($request, $next, $comment, $by) {
            $request = InscriptionRequest::whereKey($request->id)->lockForUpdate()->firstOrFail();
            $current = $request->status;
            $comment = $comment !== null ? trim($comment) : null;

            if (! $current->canTransitionTo($next)) {
                throw ValidationException::withMessages([
                    'status' => 'No se puede pasar una solicitud de "'.$this->label($current).'" a "'.$this->label($next).'".',
                ]);
            }

            if (in_array($next, [RequestStatus::Returned, RequestStatus::Rejected], true) && mb_strlen($comment ?? '') < 10) {
                throw ValidationException::withMessages(['comment' => 'Describe el motivo (mínimo 10 caracteres).']);
            }

            if ($next === RequestStatus::Approved) {
                $this->ensureApprovable($request->academic_endorsement, $request->financial_endorsement, $request->advisor);
            }

            $this->adjustSlots($request, $current, $next);

            $request->status = $next;
            $request->save();

            if ($next === RequestStatus::Approved) {
                $request->documents()->update(['status' => 'validado']);
                $request->requirementResults()->where('status', RequirementEvaluator::PENDING)
                    ->update(['status' => RequirementEvaluator::MET]);
            }

            $this->log($request, $by, $next->historyAction(), $comment ?: null);

            return $request->fresh(InscriptionRequest::FULL_RELATIONS);
        });

        $this->notifyStudent($updated, $next, $comment);

        return $updated;
    }

    /** Aviso al estudiante por la cola. El cambio ya quedó guardado: si el correo falla, no se deshace. */
    private function notifyStudent(InscriptionRequest $request, RequestStatus $status, ?string $comment): void
    {
        if (! $request->student_email || ! InscriptionStatusChanged::notifies($status)) {
            return;
        }

        $comment = $comment !== null && trim($comment) !== '' ? trim($comment) : null;

        try {
            Mail::to($request->student_email, $request->student_name)
                ->queue(new InscriptionStatusChanged($request, $status, $comment, $request->advisor?->name));
        } catch (\Throwable $e) {
            report($e);
        }
    }

    // ---- Reglas -----------------------------------------------------------------

    private function ensureApprovable(EndorsementStatus $academic, EndorsementStatus $financial, ?Advisor $advisor): void
    {
        $missing = [];
        if ($academic !== EndorsementStatus::Approved) {
            $missing[] = 'aval académico';
        }
        if ($financial !== EndorsementStatus::Approved) {
            $missing[] = 'aval financiero';
        }
        if (! $advisor) {
            $missing[] = 'docente asesor';
        }

        if ($missing) {
            throw ValidationException::withMessages([
                'status' => 'Para aprobar falta: '.implode(', ', $missing).'.',
            ]);
        }
    }

    /** El frontend envía el nombre del docente (lista desplegable). Acepta también el id. */
    private function findAdvisor(?string $value): ?Advisor
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $advisor = Advisor::where('active', true)
            ->where(fn ($q) => $q->where('name', $value)->orWhere('id', $value))
            ->first();

        if (! $advisor) {
            throw ValidationException::withMessages(['advisor' => 'El docente asesor seleccionado no existe o no está activo.']);
        }

        return $advisor;
    }

    /**
     * Cupos: una solicitud ocupa cupo mientras está activa (pendiente, en validación o aprobada).
     * Si deja de estar activa (devuelta o rechazada) libera el cupo; si vuelve a estar activa, lo ocupa.
     */
    private function adjustSlots(InscriptionRequest $request, RequestStatus $from, RequestStatus $to): void
    {
        if ($from->isActive() === $to->isActive()) {
            return;
        }

        $modality = Modality::whereKey($request->modality_id)->lockForUpdate()->first();
        if ($modality->slots === null) {
            return;
        }

        if ($to->isActive()) {
            if (! $modality->hasFreeSlots()) {
                throw new ConflictHttpException("No hay cupos disponibles en la modalidad «{$modality->name}».");
            }
            $modality->increment('slots_taken');
        } elseif ($modality->slots_taken > 0) {
            $modality->decrement('slots_taken');
        }
    }

    // ---- Utilidades -----------------------------------------------------------------

    private function describeChanges(InscriptionRequest $r, EndorsementStatus $academic, EndorsementStatus $financial, ?Advisor $advisor, array $data): array
    {
        $labels = ['pendiente' => 'pendiente', 'aprobado' => 'aprobado', 'no_aprobado' => 'no aprobado'];
        $changes = [];

        if ($r->academic_endorsement !== $academic) {
            $changes[] = 'Aval académico: '.$labels[$academic->value];
        }
        if ($r->financial_endorsement !== $financial) {
            $changes[] = 'Aval financiero: '.$labels[$financial->value];
        }
        if ($r->advisor_id !== $advisor?->id) {
            $changes[] = 'Docente asesor: '.($advisor?->name ?? 'sin asignar');
        }
        if ($r->course !== ($data['course'] ?? null)) {
            $changes[] = 'Asignatura: '.($data['course'] ?? 'sin asignar');
        }
        if ($r->nrc !== ($data['nrc'] ?? null)) {
            $changes[] = 'NRC: '.($data['nrc'] ?? 'sin asignar');
        }

        return $changes;
    }

    private function log(InscriptionRequest $request, User $by, string $action, ?string $comment): void
    {
        $request->history()->create([
            'user_id' => $by->id,
            'action' => $action,
            'performed_by' => $by->name,
            'comment' => $comment,
            'created_at' => Carbon::now(),
        ]);
        $request->touch();
    }

    private function label(RequestStatus $status): string
    {
        return match ($status) {
            RequestStatus::Pending => 'Preinscrita',
            RequestStatus::InReview => 'En validación',
            RequestStatus::Returned => 'Requiere ajustes',
            RequestStatus::Approved => 'Aprobada y asignada',
            RequestStatus::Rejected => 'No cumple',
        };
    }
}

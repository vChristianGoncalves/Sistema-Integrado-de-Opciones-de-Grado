<?php

namespace Tests\Feature;

use App\Enums\RequestStatus;
use App\Mail\InscriptionReceived;
use App\Mail\InscriptionStatusChanged;
use App\Models\InscriptionRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Correos al estudiante: confirmación de radicado y avisos de cambio de estado. */
class StudentMailTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const STUDENT_EMAIL = 'vruizc12@estudiante.ibero.edu.co';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        Mail::fake();
        $this->resetRadicadoSequence();
        $this->travelTo('2026-12-03 10:00:00');
        config(['convocatoria.frontend_url' => 'https://sia-og.example']);
    }

    private function submitAsStudent()
    {
        Sanctum::actingAs(User::where('role', 'student')->firstOrFail());

        return $this->postJson('/api/estudiantes/me/inscripciones', [
            'modality_id' => 'MOD-PP',
            'fields' => [
                'titulo' => 'Optimización de inventarios en pymes del sector logístico',
                'lineaInvestigacion' => 'Gestión de la cadena de suministro',
                'integrantes' => '1',
            ],
            'accept_terms' => '1',
            'accept_data_policy' => '1',
        ]);
    }

    private function actAsAdmin(): void
    {
        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail());
    }

    public function test_submission_queues_confirmation_to_the_student(): void
    {
        $this->submitAsStudent()->assertCreated();

        Mail::assertQueued(InscriptionReceived::class, function (InscriptionReceived $mail) {
            return $mail->hasTo(self::STUDENT_EMAIL)
                && $mail->hasReplyTo(config('convocatoria.contact_email'))
                && $mail->inscription->radicado === 'OG-2026-0159';
        });
        Mail::assertQueuedCount(1);
    }

    public function test_confirmation_content_is_in_spanish_with_link_to_my_requests(): void
    {
        $this->submitAsStudent()->assertCreated();
        $mail = new InscriptionReceived(InscriptionRequest::findOrFail('SOL-2026-0159'));

        $mail->assertHasSubject('Preinscripción radicada · OG-2026-0159');
        $mail->assertSeeInHtml('Recibimos tu preinscripción');
        $mail->assertSeeInHtml('Valentina Ruiz Castañeda');
        $mail->assertSeeInHtml('Proyecto particular');
        $mail->assertSeeInHtml('3 de diciembre de 2026');
        $mail->assertSeeInHtml('https://sia-og.example/estudiante/mis-solicitudes');
        $mail->assertSeeInHtml('Todos los derechos reservados.');
    }

    public function test_rejected_submission_sends_nothing(): void
    {
        config(['convocatoria.deadline' => '2026-08-14']);

        $this->submitAsStudent()->assertStatus(422);

        Mail::assertNothingQueued();
    }

    public function test_a_mail_failure_does_not_undo_the_submission(): void
    {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('Servidor de correo caído'));

        $this->submitAsStudent()->assertCreated()->assertJsonPath('data.radicado', 'OG-2026-0159');

        $this->assertDatabaseHas('inscription_requests', ['id' => 'SOL-2026-0159']);
    }

    public function test_status_changes_notify_the_student_with_the_comment(): void
    {
        $this->submitAsStudent()->assertCreated();
        $this->actAsAdmin();

        $this->patchJson('/api/coordinacion/solicitudes/SOL-2026-0159/estado', [
            'status' => 'devuelta',
            'comment' => 'Adjunta la ficha de resumen del proyecto.',
        ])->assertOk();

        Mail::assertQueued(InscriptionStatusChanged::class, function (InscriptionStatusChanged $mail) {
            return $mail->hasTo(self::STUDENT_EMAIL)
                && $mail->status === 'devuelta'
                && $mail->comment === 'Adjunta la ficha de resumen del proyecto.';
        });

        $mail = new InscriptionStatusChanged(
            InscriptionRequest::findOrFail('SOL-2026-0159'), RequestStatus::Returned, 'Adjunta la ficha de resumen del proyecto.',
        );
        $mail->assertHasSubject('Tu solicitud OG-2026-0159 requiere ajustes');
        $mail->assertSeeInHtml('La Coordinación solicitó ajustes');
        $mail->assertSeeInHtml('Adjunta la ficha de resumen del proyecto.');
    }

    public function test_approval_mail_names_the_advisor_and_validation_alone_sends_nothing(): void
    {
        $this->actAsAdmin();

        $this->patchJson('/api/coordinacion/solicitudes/SOL-2026-0158/estado', ['status' => 'en_revision'])->assertOk();
        $this->patchJson('/api/coordinacion/solicitudes/SOL-2026-0158/validacion', [
            'academic_endorsement' => 'aprobado',
            'financial_endorsement' => 'aprobado',
            'advisor' => 'Andrea Carolina Salazar Peña',
            'course' => 'Procesos Investigativos',
            'nrc' => null,
        ])->assertOk();

        // Guardar la validación no avisa al estudiante: solo los cambios de estado.
        Mail::assertQueuedCount(1);

        $this->patchJson('/api/coordinacion/solicitudes/SOL-2026-0158/estado', ['status' => 'aprobada'])->assertOk();

        Mail::assertQueued(InscriptionStatusChanged::class, fn (InscriptionStatusChanged $mail) => $mail->status === 'aprobada'
            && $mail->advisor === 'Andrea Carolina Salazar Peña');
        Mail::assertQueuedCount(2);

        $mail = new InscriptionStatusChanged(
            InscriptionRequest::findOrFail('SOL-2026-0158'), RequestStatus::Approved, null, 'Andrea Carolina Salazar Peña',
        );
        $mail->assertHasSubject('Tu opción de grado fue aprobada · OG-2026-0158');
        $mail->assertSeeInHtml('Andrea Carolina Salazar Peña');
        $mail->assertDontSeeInHtml('Comentario de la Coordinación');
    }
}

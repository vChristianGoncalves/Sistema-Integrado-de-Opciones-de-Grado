<?php

namespace Tests\Feature;

use App\Models\Modality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** Validación, cambio de estado y descarga de documentos (rol coordinación). */
class CoordinationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->resetRadicadoSequence();
        $this->admin = User::where('role', 'admin')->firstOrFail();
        Sanctum::actingAs($this->admin);
    }

    private function saveValidation(string $id, array $data)
    {
        return $this->patchJson("/api/coordinacion/solicitudes/{$id}/validacion", [
            'academic_endorsement' => 'pendiente',
            'financial_endorsement' => 'pendiente',
            'advisor' => null,
            'course' => 'Procesos Investigativos',
            'nrc' => null,
            ...$data,
        ]);
    }

    private function changeStatus(string $id, string $status, ?string $comment = null)
    {
        return $this->patchJson("/api/coordinacion/solicitudes/{$id}/estado", ['status' => $status, 'comment' => $comment]);
    }

    // ---- Validación -------------------------------------------------------------------

    public function test_validation_saves_endorsements_advisor_and_syncs_requirements(): void
    {
        $response = $this->saveValidation('SOL-2026-0158', [
            'academic_endorsement' => 'aprobado',
            'financial_endorsement' => 'no_aprobado',
            'advisor' => 'Andrea Carolina Salazar Peña',
            'course' => 'Trabajo de Grado I',
            'nrc' => '20145',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.academicEndorsement', 'aprobado')
            ->assertJsonPath('data.financialEndorsement', 'no_aprobado')
            ->assertJsonPath('data.advisor', 'Andrea Carolina Salazar Peña')
            ->assertJsonPath('data.course', 'Trabajo de Grado I')
            ->assertJsonPath('data.nrc', '20145');

        $requirements = collect($response->json('data.requirements'))->pluck('status', 'id');
        $this->assertSame('cumple', $requirements['REQ-AVAL-ACADEMICO']);
        $this->assertSame('no_cumple', $requirements['REQ-AVAL-FINANCIERO']);

        $last = collect($response->json('data.history'))->last();
        $this->assertSame('Validación y asignación actualizadas', $last['action']);
        $this->assertSame('Coordinación de Investigación y Creación', $last['by']);
        $this->assertStringContainsString('Docente asesor: Andrea Carolina Salazar Peña', $last['comment']);
    }

    public function test_validation_without_changes_does_not_add_history(): void
    {
        $before = count($this->getJson('/api/coordinacion/solicitudes/SOL-2026-0158')->json('data.history'));

        $this->saveValidation('SOL-2026-0158', [])->assertOk();

        $this->assertCount($before, $this->getJson('/api/coordinacion/solicitudes/SOL-2026-0158')->json('data.history'));
    }

    public function test_validation_rejects_unknown_advisor_bad_nrc_and_bad_values(): void
    {
        $this->saveValidation('SOL-2026-0158', ['advisor' => 'Docente inventado'])
            ->assertStatus(422)->assertJsonValidationErrors('advisor');

        $this->saveValidation('SOL-2026-0158', ['nrc' => '20A45'])
            ->assertStatus(422)->assertJsonPath('errors.nrc.0', 'El NRC debe tener solo números (máximo 10 dígitos).');

        $this->saveValidation('SOL-2026-0158', ['academic_endorsement' => 'quizas', 'course' => 'Cálculo'])
            ->assertStatus(422)->assertJsonValidationErrors(['academic_endorsement', 'course']);
    }

    public function test_rejected_request_cannot_be_modified(): void
    {
        $this->saveValidation('SOL-2026-0154', ['academic_endorsement' => 'aprobado'])
            ->assertStatus(409)
            ->assertJsonPath('message', 'No se puede modificar una solicitud marcada como "No cumple".');
    }

    public function test_approved_request_must_keep_approval_conditions(): void
    {
        $this->saveValidation('SOL-2026-0155', [
            'academic_endorsement' => 'aprobado', 'financial_endorsement' => 'aprobado', 'advisor' => null,
        ])->assertStatus(422)->assertJsonPath('message', 'Para aprobar falta: docente asesor.');

        // Cambiar el docente manteniendo los avales sí está permitido.
        $this->saveValidation('SOL-2026-0155', [
            'academic_endorsement' => 'aprobado', 'financial_endorsement' => 'aprobado', 'advisor' => 'Paola Andrea Cifuentes Lara',
            'course' => 'Trabajo de Grado I',
        ])->assertOk()->assertJsonPath('data.advisor', 'Paola Andrea Cifuentes Lara');
    }

    // ---- Estados ----------------------------------------------------------------------

    public function test_full_flow_from_pending_to_approved(): void
    {
        $this->changeStatus('SOL-2026-0158', 'en_revision')
            ->assertOk()
            ->assertJsonPath('data.status', 'en_revision');

        $this->changeStatus('SOL-2026-0158', 'aprobada')
            ->assertStatus(422)
            ->assertJsonPath('message', 'Para aprobar falta: aval académico, aval financiero, docente asesor.');

        $this->saveValidation('SOL-2026-0158', [
            'academic_endorsement' => 'aprobado', 'financial_endorsement' => 'aprobado', 'advisor' => 'DOC-01',
        ])->assertOk();

        $response = $this->changeStatus('SOL-2026-0158', 'aprobada', 'Cumple requisitos.')->assertOk();

        $response->assertJsonPath('data.status', 'aprobada');
        $this->assertSame(['validado'], collect($response->json('data.documents'))->pluck('status')->unique()->values()->all());
        $this->assertSame(['cumple'], collect($response->json('data.requirements'))->pluck('status')->unique()->values()->all());

        $history = collect($response->json('data.history'));
        $this->assertSame('Aprobada y docente asignado', $history->last()['action']);
        $this->assertSame('Cumple requisitos.', $history->last()['comment']);
        $this->assertContains('Bases remitidas al programa para aval académico y financiero', $history->pluck('action'));
    }

    public function test_invalid_transitions_are_rejected(): void
    {
        $this->changeStatus('SOL-2026-0158', 'aprobada')    // pendiente → aprobada (debe pasar por validación)
            ->assertStatus(422)->assertJsonPath('message', 'No se puede pasar una solicitud de "Preinscrita" a "Aprobada y asignada".');

        $this->changeStatus('SOL-2026-0155', 'en_revision') // aprobada es un estado final
            ->assertStatus(422)->assertJsonValidationErrors('status');

        $this->changeStatus('SOL-2026-0154', 'pendiente')   // rechazada es un estado final
            ->assertStatus(422);

        $this->changeStatus('SOL-2026-0158', 'inventado')
            ->assertStatus(422)->assertJsonPath('errors.status.0', 'Estado no válido.');
    }

    public function test_return_and_reject_require_a_reason(): void
    {
        $this->changeStatus('SOL-2026-0156', 'devuelta')
            ->assertStatus(422)->assertJsonPath('message', 'Describe el motivo (mínimo 10 caracteres).');

        $this->changeStatus('SOL-2026-0156', 'rechazada', 'corto')->assertStatus(422);

        $this->changeStatus('SOL-2026-0156', 'devuelta', 'Falta adjuntar el aval financiero vigente.')
            ->assertOk()
            ->assertJsonPath('data.status', 'devuelta');
    }

    public function test_slots_are_released_when_a_request_stops_being_active(): void
    {
        // SOL-2026-0157 es una Monitoría pendiente; Monitoría tiene 9 de 12 cupos ocupados.
        $this->changeStatus('SOL-2026-0157', 'rechazada', 'No cumple el promedio mínimo exigido.')->assertOk();

        $this->assertSame(8, Modality::find('MOD-MON')->slots_taken);
    }

    // ---- Descarga de documentos -------------------------------------------------------------

    public function test_coordination_downloads_a_document_uploaded_by_the_student(): void
    {
        Sanctum::actingAs(User::where('role', 'student')->firstOrFail());
        $this->post('/api/estudiantes/me/inscripciones', [
            'modality_id' => 'MOD-PP',
            'fields' => ['titulo' => 'Proyecto', 'lineaInvestigacion' => 'Logística', 'integrantes' => '1'],
            'documents' => ['ficha_resumen' => [UploadedFile::fake()->createWithContent('Mi ficha.pdf', '%PDF-1.4 contenido')]],
            'accept_terms' => '1',
            'accept_data_policy' => '1',
        ], ['Accept' => 'application/json'])->assertCreated();

        Sanctum::actingAs($this->admin);
        $document = $this->getJson('/api/coordinacion/solicitudes/SOL-2026-0159')->json('data.documents.0');
        $this->assertTrue($document['downloadable']);

        $response = $this->get("/api/coordinacion/solicitudes/SOL-2026-0159/documentos/{$document['id']}");

        $response->assertOk()->assertDownload('Mi ficha.pdf');
        $this->assertSame('%PDF-1.4 contenido', $response->streamedContent());
    }

    public function test_seed_documents_have_no_file_and_documents_are_scoped_to_their_request(): void
    {
        $seedDocument = $this->getJson('/api/coordinacion/solicitudes/SOL-2026-0158')->json('data.documents.0');
        $this->assertFalse($seedDocument['downloadable']);

        $this->getJson("/api/coordinacion/solicitudes/SOL-2026-0158/documentos/{$seedDocument['id']}")
            ->assertNotFound()
            ->assertJsonPath('message', 'El archivo no está disponible en el servidor (las solicitudes de prueba no tienen archivos adjuntos).');

        // El documento existe, pero pertenece a otra solicitud.
        $this->getJson("/api/coordinacion/solicitudes/SOL-2026-0157/documentos/{$seedDocument['id']}")
            ->assertNotFound();
    }

    // ---- Roles ------------------------------------------------------------------------------

    public function test_students_cannot_use_coordination_actions(): void
    {
        Sanctum::actingAs(User::where('role', 'student')->firstOrFail());

        $this->changeStatus('SOL-2026-0158', 'en_revision')->assertForbidden();
        $this->saveValidation('SOL-2026-0158', ['academic_endorsement' => 'aprobado'])->assertForbidden();
    }
}

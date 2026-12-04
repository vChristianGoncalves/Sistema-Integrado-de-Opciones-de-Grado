<?php

namespace Tests\Feature;

use App\Models\InscriptionRequest;
use App\Models\Modality;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/** POST /api/estudiantes/me/inscripciones */
class InscriptionSubmissionTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const URL = '/api/estudiantes/me/inscripciones';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->resetRadicadoSequence();
        $this->travelTo('2026-12-03 10:00:00');
        Sanctum::actingAs(User::where('role', 'student')->firstOrFail());
    }

    /** Envío válido de "Proyecto particular" (la estudiante de prueba cumple sus requisitos). */
    private function validPayload(array $overrides = []): array
    {
        return array_replace_recursive([
            'modality_id' => 'MOD-PP',
            'fields' => [
                'titulo' => 'Optimización de inventarios en pymes del sector logístico',
                'lineaInvestigacion' => 'Gestión de la cadena de suministro',
                'integrantes' => '1',
            ],
            'observations' => 'Sin observaciones.',
            'accept_terms' => '1',
            'accept_data_policy' => '1',
        ], $overrides);
    }

    private function submit(array $payload, array $files = [])
    {
        return $this->post(self::URL, [...$payload, 'documents' => $files], ['Accept' => 'application/json']);
    }

    public function test_successful_submission_returns_radicado_and_stores_everything(): void
    {
        $pdf = UploadedFile::fake()->create('ficha resumen.pdf', 150, 'application/pdf');

        $response = $this->submit($this->validPayload(), ['ficha_resumen' => [$pdf]]);

        $response->assertCreated()
            ->assertJsonPath('data.id', 'SOL-2026-0159')
            ->assertJsonPath('data.radicado', 'OG-2026-0159')
            ->assertJsonPath('data.status', 'pendiente')
            ->assertJsonStructure(['data' => ['submittedAt']]);

        $request = InscriptionRequest::with(InscriptionRequest::FULL_RELATIONS)->findOrFail('SOL-2026-0159');

        // Copia del perfil del estudiante y constancia de consentimiento.
        $this->assertSame('Valentina Ruiz Castañeda', $request->student_name);
        $this->assertSame('100184512', $request->student_code);
        $this->assertSame('202620', $request->period);
        $this->assertSame('Procesos Investigativos', $request->course);
        $this->assertNotNull($request->terms_accepted_at);
        $this->assertNotNull($request->data_policy_accepted_at);

        // Campos en el orden de la modalidad (los vacíos no se guardan).
        $this->assertSame(['titulo', 'lineaInvestigacion', 'integrantes'], $request->details->pluck('key')->all());

        // Requisitos: automáticos "cumple", manuales (avales) "pendiente".
        $this->assertSame([
            'REQ-AVANCE-60' => 'cumple',
            'REQ-COMPONENTE-INV' => 'cumple',
            'REQ-AVAL-ACADEMICO' => 'pendiente',
            'REQ-AVAL-FINANCIERO' => 'pendiente',
        ], $request->requirementResults->pluck('status', 'requirement_id')->all());

        // Soporte guardado en el disco privado con nombre generado por el servidor.
        $document = $request->documents->first();
        $this->assertSame('ficha resumen.pdf', $document->file_name);
        $this->assertStringStartsWith('solicitudes/OG-2026-0159/ficha_resumen-1-', $document->path);
        Storage::disk('local')->assertExists($document->path);

        $this->assertSame('Preinscripción radicada', $request->history->first()->action);
    }

    public function test_new_request_appears_in_coordination_with_frontend_shape(): void
    {
        $this->submit($this->validPayload())->assertCreated();

        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail());
        $list = $this->getJson('/api/coordinacion/solicitudes')->json('data');

        $mockKeys = array_keys(json_decode(file_get_contents(database_path('seeders/data/solicitudes.json')), true)[0]);
        $this->assertSame('SOL-2026-0159', $list[0]['id']);
        $this->assertEqualsCanonicalizing($mockKeys, array_keys($list[0]));
        $this->assertSame('Proyecto particular', $list[0]['modalityName']);
    }

    /** "Mis solicitudes" del frontend: el estudiante ve solo las suyas, con el estado y los comentarios de coordinación. */
    public function test_student_sees_own_requests_and_coordination_updates(): void
    {
        $student = User::where('role', 'student')->firstOrFail();
        $this->submit($this->validPayload())->assertCreated();

        $this->getJson(self::URL)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.radicado', 'OG-2026-0159')
            ->assertJsonPath('data.0.status', 'pendiente')
            ->assertJsonPath('data.0.history.0.action', 'Preinscripción radicada');

        // Otro estudiante no la ve.
        Sanctum::actingAs($this->createStudentUser('EST-002', '100200300'));
        $this->getJson(self::URL)->assertOk()->assertExactJson(['data' => []]);

        // La coordinación la devuelve con un comentario: el estudiante lo ve.
        Sanctum::actingAs(User::where('role', 'admin')->firstOrFail());
        $this->patchJson('/api/coordinacion/solicitudes/SOL-2026-0159/estado', [
            'status' => 'devuelta',
            'comment' => 'Adjunta la ficha de resumen del proyecto.',
        ])->assertOk();

        Sanctum::actingAs($student);
        $this->getJson(self::URL)
            ->assertJsonPath('data.0.status', 'devuelta')
            ->assertJsonPath('data.0.history.1.comment', 'Adjunta la ficha de resumen del proyecto.');
    }

    public function test_consecutive_numbers(): void
    {
        $this->submit($this->validPayload())->assertJsonPath('data.radicado', 'OG-2026-0159');

        // Otro estudiante distinto radica después.
        $other = $this->createStudentUser('EST-002', '100200300');
        Sanctum::actingAs($other);
        $this->submit($this->validPayload())->assertJsonPath('data.radicado', 'OG-2026-0160');
    }

    public function test_only_one_active_request_per_student(): void
    {
        $this->submit($this->validPayload())->assertCreated();

        $this->submit(['modality_id' => 'MOD-APD', 'accept_terms' => '1', 'accept_data_policy' => '1', 'fields' => $this->allFields('MOD-APD')])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Ya tienes una inscripción registrada (OG-2026-0159). Solo se puede desarrollar una opción de grado.');
    }

    public function test_required_fields_and_consent_are_validated_in_spanish(): void
    {
        $payload = $this->validPayload();
        unset($payload['fields']['titulo'], $payload['accept_terms']);

        $response = $this->submit($payload);

        $response->assertStatus(422)->assertJsonValidationErrors(['fields.titulo', 'accept_terms']);
        $this->assertSame('«Título tentativo del proyecto» es obligatorio.', $response->json('errors')['fields.titulo'][0]);
        $this->assertStringContainsString('(y 1 error más)', $response->json('message'));
    }

    public function test_select_field_only_accepts_its_options(): void
    {
        $this->submit($this->validPayload(['fields' => ['integrantes' => '7']]))
            ->assertStatus(422)
            ->assertJsonValidationErrors('fields.integrantes');
    }

    public function test_document_type_and_size_follow_the_modality_definition(): void
    {
        $exe = UploadedFile::fake()->create('ficha.exe', 10, 'application/x-msdownload');
        $this->submit($this->validPayload(), ['ficha_resumen' => [$exe]])
            ->assertStatus(422)->assertJsonValidationErrors('documents.ficha_resumen.0');

        $huge = UploadedFile::fake()->create('ficha.pdf', 11 * 1024, 'application/pdf'); // límite 10 MB
        $this->submit($this->validPayload(), ['ficha_resumen' => [$huge]])
            ->assertStatus(422)->assertJsonValidationErrors('documents.ficha_resumen.0');

        $two = [UploadedFile::fake()->create('a.pdf', 10, 'application/pdf'), UploadedFile::fake()->create('b.pdf', 10, 'application/pdf')];
        $this->submit($this->validPayload(), ['ficha_resumen' => $two])
            ->assertStatus(422)->assertJsonValidationErrors('documents.ficha_resumen');

        $this->assertSame(0, InscriptionRequest::where('student_code', '100184512')->count());
    }

    public function test_required_document_is_enforced(): void
    {
        // Monitoría exige la recomendación docente.
        $this->submit(['modality_id' => 'MOD-MON', 'accept_terms' => '1', 'accept_data_policy' => '1', 'fields' => $this->monitoriaFields()])
            ->assertStatus(422)
            ->assertJsonValidationErrors('documents.recomendacion_docente');
    }

    public function test_modality_not_available_for_student_level(): void
    {
        // Coinvestigador es solo de posgrado; la estudiante es de pregrado.
        $this->submit(['modality_id' => 'MOD-COI', 'accept_terms' => '1', 'accept_data_policy' => '1', 'fields' => $this->allFields('MOD-COI')])
            ->assertStatus(422)
            ->assertJsonValidationErrors('modality_id');
    }

    public function test_mandatory_requirement_not_met_blocks_submission(): void
    {
        // Semillero exige 2 periodos en semillero; la estudiante tiene 1.
        $response = $this->submit(
            ['modality_id' => 'MOD-SEM', 'accept_terms' => '1', 'accept_data_policy' => '1', 'fields' => $this->allFields('MOD-SEM')],
            ['aval_semillero' => [UploadedFile::fake()->create('aval.pdf', 50, 'application/pdf')]],
        );

        $response->assertStatus(422)->assertJsonValidationErrors('requirements');
        $this->assertStringContainsString('Miembro activo de semillero', $response->json('message'));
        Storage::disk('local')->assertDirectoryEmpty('/');
    }

    public function test_full_modality_rejects_with_409_and_slots_are_counted(): void
    {
        // Pasantía tiene 6 de 6 cupos ocupados.
        $this->submit(
            ['modality_id' => 'MOD-PAS', 'accept_terms' => '1', 'accept_data_policy' => '1', 'fields' => $this->allFields('MOD-PAS')],
            ['carta_intencion' => [UploadedFile::fake()->create('carta.pdf', 50, 'application/pdf')]],
        )->assertStatus(409)->assertJsonPath('message', 'No hay cupos disponibles en la modalidad «Pasantía investigativa».');

        // Monitoría tiene 9 de 12: al radicar pasa a 10.
        $this->submit(
            ['modality_id' => 'MOD-MON', 'accept_terms' => '1', 'accept_data_policy' => '1', 'fields' => $this->monitoriaFields()],
            ['recomendacion_docente' => [UploadedFile::fake()->create('rec.pdf', 50, 'application/pdf')]],
        )->assertCreated();
        $this->assertSame(10, Modality::find('MOD-MON')->slots_taken);
    }

    public function test_closed_call_rejects_submission(): void
    {
        config(['convocatoria.deadline' => '2026-08-14']);

        $this->submit($this->validPayload())
            ->assertStatus(422)
            ->assertJsonPath('message', 'La convocatoria de inscripción cerró el 14 de agosto de 2026.');
    }

    public function test_deadline_day_is_still_open(): void
    {
        config(['convocatoria.deadline' => '2026-12-03']);

        $this->submit($this->validPayload())->assertCreated();
    }

    // ---- Ayudas ------------------------------------------------------------------

    /** Valores válidos para todos los campos obligatorios de una modalidad. */
    private function allFields(string $modalityId): array
    {
        return collect(Modality::findOrFail($modalityId)->fields)
            ->mapWithKeys(fn ($f) => [$f['key'] => match ($f['type'] ?? 'text') {
                'select' => $f['options'][0],
                'email' => 'docente@academico.ibero.edu.co',
                default => 'Texto de prueba para '.$f['key'],
            }])->all();
    }

    private function monitoriaFields(): array
    {
        return $this->allFields('MOD-MON');
    }

    private function createStudentUser(string $id, string $code): User
    {
        $base = Student::findOrFail('EST-001')->replicate();
        $base->id = $id;
        $base->code = $code;
        $base->email = "{$code}@estudiante.ibero.edu.co";
        $base->save();

        return User::factory()->create(['role' => 'student', 'student_id' => $id]);
    }
}

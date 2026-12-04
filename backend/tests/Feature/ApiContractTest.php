<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Comprueba que la API responda con la misma forma que los datos simulados del frontend
 * (database/seeders/data = src/simulados), para poder poner VITE_USE_MOCK_DATA=false sin tocar vistas.
 */
class ApiContractTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private function mockData(string $file): array
    {
        return json_decode(file_get_contents(database_path("seeders/data/{$file}.json")), true);
    }

    private function actingAsStudent(): User
    {
        return Sanctum::actingAs(User::where('role', 'student')->firstOrFail());
    }

    private function actingAsAdmin(): User
    {
        return Sanctum::actingAs(User::where('role', 'admin')->firstOrFail());
    }

    // ---- Estudiante -------------------------------------------------------------

    public function test_profile_matches_mock_exactly(): void
    {
        $this->actingAsStudent();

        $profile = $this->getJson('/api/estudiantes/me/perfil')->assertOk()->json('data');

        $this->assertEquals($this->mockData('estudiantes')[0], $profile);
    }

    public function test_modalities_match_mock_exactly_and_in_order(): void
    {
        $this->actingAsStudent();

        $modalities = $this->getJson('/api/modalidades')->assertOk()->json('data');

        $this->assertEquals($this->mockData('modalidades'), $modalities);
    }

    public function test_requirements_match_mock(): void
    {
        $this->actingAsStudent();

        $requirements = collect($this->getJson('/api/requisitos')->assertOk()->json('data'))->keyBy('id');

        foreach ($this->mockData('requisitos') as $expected) {
            $this->assertEquals($expected, $requirements[$expected['id']]);
        }
        $this->assertCount(count($this->mockData('requisitos')), $requirements);
    }

    public function test_student_with_no_requests_gets_empty_list(): void
    {
        $this->actingAsStudent();

        $this->getJson('/api/estudiantes/me/inscripciones')->assertOk()->assertExactJson(['data' => []]);
    }

    // ---- Coordinación -----------------------------------------------------------

    public function test_request_list_has_same_fields_and_values_as_mock(): void
    {
        $this->actingAsAdmin();

        $list = collect($this->getJson('/api/coordinacion/solicitudes')->assertOk()->json('data'))->keyBy('id');
        $mock = $this->mockData('solicitudes');

        $this->assertCount(count($mock), $list);

        foreach ($mock as $expected) {
            $actual = $list[$expected['id']];

            // Mismas claves que el mock (la API puede añadir datos dentro de "documents").
            $this->assertEqualsCanonicalizing(array_keys($expected), array_keys($actual), $expected['id']);

            foreach (['radicado', 'studentName', 'studentCode', 'modalityId', 'modalityName', 'status',
                'academicEndorsement', 'financialEndorsement', 'advisor', 'course', 'period', 'gpa',
                'academicProgress', 'researchGrade', 'details', 'requirements', 'observations'] as $key) {
                $this->assertEquals($expected[$key], $actual[$key], "{$expected['id']}.{$key}");
            }

            $this->assertEquals($expected['nrc'] === null ? null : (string) $expected['nrc'], $actual['nrc']);

            // Misma fecha y hora (la API responde en hora de Colombia, igual que el mock).
            $this->assertSame(strtotime($expected['submittedAt']), strtotime($actual['submittedAt']));

            $this->assertEquals(
                array_map(fn ($h) => [...$h, 'date' => strtotime($h['date'])], $expected['history']),
                array_map(fn ($h) => [...$h, 'date' => strtotime($h['date'])], $actual['history']),
                "{$expected['id']}.history",
            );

            $this->assertEquals(
                array_map(fn ($d) => array_intersect_key($d, array_flip(['key', 'label', 'fileName', 'size', 'status'])), $actual['documents']),
                $expected['documents'],
                "{$expected['id']}.documents",
            );
        }
    }

    public function test_request_list_is_newest_first(): void
    {
        $this->actingAsAdmin();

        $ids = collect($this->getJson('/api/coordinacion/solicitudes')->json('data'))->pluck('id');

        $this->assertSame('SOL-2026-0158', $ids->first());
    }

    public function test_request_filters_and_search(): void
    {
        $this->actingAsAdmin();
        $mock = collect($this->mockData('solicitudes'));

        $pending = $this->getJson('/api/coordinacion/solicitudes?status=pendiente')->json('data');
        $this->assertCount($mock->where('status', 'pendiente')->count(), $pending);

        $byFaculty = $this->getJson('/api/coordinacion/solicitudes?faculty=FCE')->json('data');
        $this->assertCount($mock->where('facultyCode', 'FCE')->count(), $byFaculty);

        // Búsqueda sin distinguir mayúsculas, por nombre o por radicado.
        $this->assertCount(1, $this->getJson('/api/coordinacion/solicitudes?search=camilo andrés')->json('data'));
        $this->assertCount(1, $this->getJson('/api/coordinacion/solicitudes?search=og-2026-0158')->json('data'));

        $this->getJson('/api/coordinacion/solicitudes?status=inventado')->assertStatus(422);
    }

    public function test_request_detail_and_404_in_spanish(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/coordinacion/solicitudes/SOL-2026-0158')
            ->assertOk()
            ->assertJsonPath('data.radicado', 'OG-2026-0158');

        $this->getJson('/api/coordinacion/solicitudes/SOL-0000-0000')
            ->assertNotFound()
            ->assertJsonPath('message', 'El recurso solicitado no existe.');
    }

    public function test_advisors_match_mock_and_filter_by_faculty(): void
    {
        $this->actingAsAdmin();

        $advisors = $this->getJson('/api/coordinacion/docentes')->assertOk()->json('data');
        $this->assertEqualsCanonicalizing($this->mockData('docentes'), $advisors);

        $fce = $this->getJson('/api/coordinacion/docentes?faculty=FCE')->json('data');
        $this->assertNotEmpty($fce);
        $this->assertSame(['FCE'], array_values(array_unique(array_column($fce, 'facultyCode'))));
    }

    // ---- Roles --------------------------------------------------------------------

    public function test_student_cannot_use_coordination_endpoints(): void
    {
        $this->actingAsStudent();

        $this->getJson('/api/coordinacion/solicitudes')
            ->assertForbidden()
            ->assertJsonPath('message', 'No tienes permisos para realizar esta acción.');
        $this->getJson('/api/coordinacion/docentes')->assertForbidden();
    }

    public function test_admin_cannot_use_student_endpoints(): void
    {
        $this->actingAsAdmin();

        $this->getJson('/api/estudiantes/me/perfil')->assertForbidden();
    }

    public function test_student_user_without_profile_gets_clear_404(): void
    {
        Sanctum::actingAs(User::factory()->create(['role' => 'student']));

        $this->getJson('/api/estudiantes/me/perfil')
            ->assertNotFound()
            ->assertJsonPath('message', fn ($m) => str_contains($m, 'perfil académico'));
    }
}

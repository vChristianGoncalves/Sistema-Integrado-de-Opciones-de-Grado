<?php

namespace Tests\Feature;

use Tests\TestCase;

/** GET /api/convocatoria: única fuente de periodos y fecha límite para el frontend. */
class ConvocatoriaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-04 10:00:00');
        config([
            'convocatoria.title' => 'Convocatoria de prueba',
            'convocatoria.periods' => '2027-10 · 2027-14-24 · P1',
            'convocatoria.note' => 'Nota de prueba.',
        ]);
    }

    public function test_open_call_with_deadline_is_public_and_has_frontend_shape(): void
    {
        config(['convocatoria.deadline' => '2027-02-13']);

        // Sin token: la pantalla puede mostrarla antes de iniciar sesión.
        $this->getJson('/api/convocatoria')
            ->assertOk()
            ->assertExactJson(['data' => [
                'title' => 'Convocatoria de prueba',
                'periods' => '2027-10 · 2027-14-24 · P1',
                'deadline' => '2027-02-13',
                'deadlineText' => '13 de febrero de 2027',
                'open' => true,
                'note' => 'Nota de prueba.',
            ]]);
    }

    public function test_call_is_closed_after_the_deadline_day(): void
    {
        config(['convocatoria.deadline' => '2026-12-03']);

        $this->getJson('/api/convocatoria')
            ->assertJsonPath('data.open', false)
            ->assertJsonPath('data.deadlineText', '3 de diciembre de 2026');
    }

    public function test_deadline_day_counts_until_midnight(): void
    {
        config(['convocatoria.deadline' => '2026-12-04']);
        $this->travelTo('2026-12-04 23:59:00');

        $this->getJson('/api/convocatoria')->assertJsonPath('data.open', true);
    }

    public function test_without_deadline_the_call_is_open(): void
    {
        config(['convocatoria.deadline' => null]);

        $this->getJson('/api/convocatoria')
            ->assertJsonPath('data.open', true)
            ->assertJsonPath('data.deadline', null)
            ->assertJsonPath('data.deadlineText', null);
    }
}

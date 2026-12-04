<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    protected bool $seed = true;

    private const STUDENT = ['email' => 'vruizc12@estudiante.ibero.edu.co', 'password' => 'Estudiante2026*'];

    private const ADMIN = ['email' => 'coord.investigaciones@academico.ibero.edu.co', 'password' => 'Coordinacion2026*'];

    public function test_student_logs_in_and_receives_token_and_user(): void
    {
        $response = $this->postJson('/api/auth/login', self::STUDENT);

        $response->assertOk()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role', 'position', 'studentId']])
            ->assertJsonPath('user.role', 'student')
            ->assertJsonPath('user.studentId', 'EST-001')
            ->assertJsonMissingPath('user.password');
    }

    public function test_admin_logs_in_without_student_id(): void
    {
        $this->postJson('/api/auth/login', self::ADMIN)
            ->assertOk()
            ->assertJsonPath('user.role', 'admin')
            ->assertJsonMissingPath('user.studentId');
    }

    public function test_email_is_case_insensitive(): void
    {
        $this->postJson('/api/auth/login', [...self::STUDENT, 'email' => '  VRUIZC12@Estudiante.Ibero.edu.co '])
            ->assertOk();
    }

    public function test_wrong_password_returns_laravel_style_422(): void
    {
        $this->postJson('/api/auth/login', [...self::STUDENT, 'password' => 'incorrecta'])
            ->assertStatus(422)
            ->assertJsonPath('message', 'Correo o contraseña incorrectos.')
            ->assertJsonValidationErrors('email');
    }

    public function test_login_is_rate_limited(): void
    {
        foreach (range(1, 5) as $_) {
            $this->postJson('/api/auth/login', [...self::STUDENT, 'password' => 'x'])->assertStatus(422);
        }

        $this->postJson('/api/auth/login', self::STUDENT)->assertStatus(429);
    }

    public function test_me_and_logout_with_bearer_token(): void
    {
        $token = $this->postJson('/api/auth/login', self::STUDENT)->json('token');

        $this->withToken($token)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('user.email', self::STUDENT['email']);

        $this->withToken($token)->postJson('/api/auth/logout')->assertNoContent();

        $this->assertSame(0, User::where('email', self::STUDENT['email'])->first()->tokens()->count());
    }

    public function test_requests_without_token_get_401_in_json(): void
    {
        $this->getJson('/api/auth/me')
            ->assertUnauthorized()
            ->assertJsonStructure(['message']);
    }

    public function test_requests_without_token_or_accept_header_get_401_not_500(): void
    {
        // Sin "Accept: application/json" (navegador, curl): antes intentaba redirigir a 'login' y daba 500.
        $this->get('/api/modalidades')
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Tu sesión expiró o no es válida. Ingresa de nuevo.');
    }
}

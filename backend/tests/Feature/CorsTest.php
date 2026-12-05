<?php

namespace Tests\Feature;

use Tests\TestCase;

/** El frontend en Vercel llama a la API en Azure: solo los orígenes configurados pueden hacerlo. */
class CorsTest extends TestCase
{
    private function preflight(string $origin)
    {
        return $this->call('OPTIONS', '/api/convocatoria', server: [
            'HTTP_ORIGIN' => $origin,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ]);
    }

    public function test_configured_origin_and_pattern_are_allowed_others_are_not(): void
    {
        config([
            'cors.allowed_origins' => ['https://sia-og.vercel.app'],
            'cors.allowed_origins_patterns' => ['#^https://sia-og-[a-z0-9-]+\.vercel\.app$#'],
        ]);

        $this->preflight('https://sia-og.vercel.app')
            ->assertHeader('Access-Control-Allow-Origin', 'https://sia-og.vercel.app');

        $this->preflight('https://sia-og-git-feature-demo-equipo.vercel.app')
            ->assertHeader('Access-Control-Allow-Origin', 'https://sia-og-git-feature-demo-equipo.vercel.app');

        $this->preflight('https://otra-app.vercel.app')->assertHeaderMissing('Access-Control-Allow-Origin');
    }
}

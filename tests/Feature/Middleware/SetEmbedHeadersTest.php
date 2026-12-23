<?php

namespace Tests\Feature\Middleware;

use Tests\TestCase;

class SetEmbedHeadersTest extends TestCase
{
    /** @test */
    public function it_prevents_framing_by_default(): void
    {
        $this->get('/login')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    /** @test */
    public function it_allows_configured_origins_to_frame_the_app(): void
    {
        config(['embed.allowed_origins' => ['https://www.example.com', 'https://app.example.com']]);

        $response = $this->get('/login');

        $response->assertHeaderMissing('X-Frame-Options');
        $this->assertEquals(
            "frame-ancestors 'self' https://www.example.com https://app.example.com",
            $response->headers->get('Content-Security-Policy')
        );
    }
}

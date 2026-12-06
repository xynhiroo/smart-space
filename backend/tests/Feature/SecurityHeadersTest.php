<?php

namespace Tests\Feature;

use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_login_pages_include_security_headers_and_report_only_csp_without_hsts_on_http(): void
    {
        foreach ([route('admin.login'), route('mahasiswa.login')] as $url) {
            $response = $this->get($url);

            $response->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff')
                ->assertHeader('X-Frame-Options', 'DENY')
                ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
                ->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()')
                ->assertHeader('Content-Security-Policy-Report-Only');

            $this->assertFalse($response->headers->has('Strict-Transport-Security'));
        }
    }

    public function test_hsts_only_sent_in_production_over_https(): void
    {
        $originalEnv = $this->app['env'];
        $this->app['env'] = 'production';

        try {
            $httpResponse = $this->get('http://localhost/admin/login');
            $httpResponse->assertOk();
            $this->assertFalse($httpResponse->headers->has('Strict-Transport-Security'));

            $httpsResponse = $this->get('https://localhost/admin/login');
            $httpsResponse->assertOk()
                ->assertHeader('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        } finally {
            $this->app['env'] = $originalEnv;
        }
    }
}

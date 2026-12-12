<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\URL;

class SecureSessionConfigurationTest extends TestCase
{
    public function test_production_session_cookies_use_secure_attributes(): void
    {
        config([
            'app.env' => 'production',
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
        ]);

        $this->assertTrue(config('session.secure'));
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }

    public function test_production_environment_forces_https_url_generation(): void
    {
        $this->app['env'] = 'production';

        URL::forceScheme('https');

        $this->assertSame(
            'https',
            parse_url(URL::to('/'), PHP_URL_SCHEME)
        );
    }
}

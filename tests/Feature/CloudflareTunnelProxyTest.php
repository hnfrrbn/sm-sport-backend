<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CloudflareTunnelProxyTest extends TestCase
{
    use RefreshDatabase;

    public function test_should_force_https_scheme_matches_forwarded_proto_and_trycloudflare_host(): void
    {
        $forwardedHttpsRequest = Request::create('http://127.0.0.1:8000/', 'GET', [], [], [], [
            'HTTP_HOST' => '127.0.0.1:8000',
            'HTTP_X_FORWARDED_PROTO' => 'https',
        ]);
        $this->assertTrue(AppServiceProvider::shouldForceHttpsScheme($forwardedHttpsRequest));

        $tryCloudflareHostRequest = Request::create('http://sm-sport-demo.trycloudflare.com/', 'GET');
        $this->assertTrue(AppServiceProvider::shouldForceHttpsScheme($tryCloudflareHostRequest));

        $forwardedTunnelHostRequest = Request::create('http://127.0.0.1:8000/', 'GET', [], [], [], [
            'HTTP_HOST' => '127.0.0.1:8000',
            'HTTP_X_FORWARDED_HOST' => 'sm-sport-demo.trycloudflare.com',
        ]);
        $this->assertTrue(AppServiceProvider::shouldForceHttpsScheme($forwardedTunnelHostRequest));

        $local8001Request = Request::create('http://127.0.0.1:8001/login', 'GET');
        $this->assertFalse(AppServiceProvider::shouldForceHttpsScheme($local8001Request));

        $localhostRequest = Request::create('http://localhost:8000/beranda', 'GET');
        $this->assertFalse(AppServiceProvider::shouldForceHttpsScheme($localhostRequest));
    }

    public function test_cloudflare_tunnel_proxy_requests_use_https_assets_and_complete_admin_login_without_419(): void
    {
        $admin = User::create([
            'name' => 'Admin Tunnel',
            'email' => 'admin-tunnel@example.com',
            'password' => Hash::make('Password123!'),
            'role' => 'admin',
            'status' => 'active',
        ]);

        $proxyHeaders = [
            'HTTP_HOST' => 'sm-sport-demo.trycloudflare.com',
            'HTTP_X_FORWARDED_HOST' => 'sm-sport-demo.trycloudflare.com',
            'HTTP_X_FORWARDED_PROTO' => 'https',
            'HTTP_X_FORWARDED_PORT' => '443',
            'REMOTE_ADDR' => '127.0.0.1',
        ];

        $home = $this->withServerVariables($proxyHeaders)->get('/');
        $home->assertOk();
        $home->assertSee('https://sm-sport-demo.trycloudflare.com/images/futsal-arena.jpg', false);

        $loginPage = $this->withServerVariables($proxyHeaders)->get('/login');
        $loginPage->assertOk();
        $loginPage->assertSee('action="https://sm-sport-demo.trycloudflare.com/login"', false);

        $loginPost = $this->withServerVariables($proxyHeaders)->post('/login', [
            'email' => 'admin-tunnel@example.com',
            'password' => 'Password123!',
        ]);
        $loginPost->assertRedirect('https://sm-sport-demo.trycloudflare.com/admin/dashboard');
        $this->assertAuthenticatedAs($admin);
    }

    public function test_local_http_access_remains_http_and_environment_config_is_safe(): void
    {
        $this->assertNull(config('app.asset_url'));
        $this->assertNull(config('session.domain'));
        $this->assertTrue(file_exists(public_path('storage')) && is_dir(public_path('storage')));
        $this->assertFileDoesNotExist(public_path('hot'));

        $home8001 = $this->get('http://127.0.0.1:8001/');
        $home8001->assertOk();
        $home8001->assertSee('http://127.0.0.1:8001/images/futsal-arena.jpg', false);

        $home8000 = $this->get('http://127.0.0.1:8000/');
        $home8000->assertOk();
        $home8000->assertSee('http://127.0.0.1:8000/images/futsal-arena.jpg', false);
    }
}

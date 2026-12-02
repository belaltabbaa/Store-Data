<?php

namespace Tests\Feature;

use App\Http\Middleware\LocalCsrfProtection;
use App\Models\User;
use Illuminate\Auth\SessionGuard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LocalHostingTest extends TestCase
{
    use RefreshDatabase;

    public function test_theme_controls_are_available_to_guests_and_logged_in_users(): void
    {
        $this->get('/login')->assertOk()->assertSee('data-theme-toggle', false)->assertSee('/js/theme.js', false)->assertSee('/css/themes.css', false);
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertOk()->assertSee('data-theme-toggle', false);
    }

    public function test_localhost_cookies_are_isolated_from_other_applications(): void
    {
        $response = $this->get('/login')->assertOk();
        $name = config('session.cookie');
        $this->assertStringStartsWith('aidiyat_', $name);
        $response->assertCookie($name);
        $response->assertCookieMissing('laravel_session');
        $response->assertCookieMissing('XSRF-TOKEN');
    }

    public function test_form_csrf_validation_is_preserved_without_the_shared_cookie(): void
    {
        // The middleware bypasses CSRF while APP_ENV=testing. Restore real behavior here.
        $this->app['env'] = 'local';
        $this->post('/login', ['username' => 'nobody', 'password' => 'password'])->assertStatus(419);
        $this->assertContains(LocalCsrfProtection::class, app('router')->getMiddlewareGroups()['web']);
    }

    public function test_remember_me_cookie_is_also_specific_to_this_installation(): void
    {
        $user = User::factory()->create();
        $response = $this->post('/login', ['username' => $user->username, 'password' => 'password', 'remember' => true])->assertRedirect(route('details.create'));
        $cookie = Auth::guard('web')->getRecallerName();
        $this->assertStringStartsWith('remember_aidiyat_web_', $cookie);
        $response->assertCookie($cookie);
        $response->assertCookieMissing('remember_web_'.sha1(SessionGuard::class));
    }

    public function test_generated_links_and_assets_follow_the_actual_request_host_and_port(): void
    {
        $this->get('http://127.0.0.1:8097/login')->assertOk()
            ->assertSee('http://127.0.0.1:8097/js/theme.js', false)
            ->assertSee('action="http://127.0.0.1:8097/login"', false);
    }
}

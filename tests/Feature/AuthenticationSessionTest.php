<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationSessionTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_session_persists_across_requests_to_invoice_create(): void
    {
        $user = User::factory()->create([
            'email'    => 'session-test@example.com',
            'password' => 'password',
            'role'     => 'admin',
        ]);

        $this->post('/login', [
            'email'    => 'session-test@example.com',
            'password' => 'password',
        ])->assertRedirect('/');

        $this->get('/invoices/create')->assertOk();
        $this->assertAuthenticatedAs($user);
    }

    public function test_guest_cannot_access_invoice_create(): void
    {
        $this->get('/invoices/create')->assertRedirect('/login');
    }

    public function test_invoice_create_first_form_in_document_is_logout_not_store(): void
    {
        $user = User::factory()->create([
            'email'    => 'first-form@example.com',
            'password' => 'password',
            'role'     => 'admin',
        ]);

        $html = $this->actingAs($user)->get(route('invoices.create'))->assertOk()->getContent();

        $this->assertStringContainsString('id="invoice-create-form"', $html);

        if (preg_match('/<form[^>]*\baction="([^"]*)"/', $html, $m)) {
            $this->assertSame(
                route('logout'),
                $m[1],
                'First form in the DOM is logout; invoice submit must target #invoice-create-form, not querySelector("form").'
            );
        } else {
            $this->fail('No form found in response');
        }
    }

    public function test_valet_style_host_is_not_redirected_to_localhost(): void
    {
        // APP_URL still localhost (common misconfiguration); browser uses a .test host
        config(['app.url' => 'http://localhost:8000']);

        $response = $this->call('GET', '/login', [], [], [], [
            'HTTP_HOST'   => 'inventory.test',
            'SERVER_PORT' => '80',
        ]);

        $response->assertOk();
        $location = $response->headers->get('Location');
        if ($location !== null) {
            $this->assertStringNotContainsString('http://localhost', $location);
        }
    }
}

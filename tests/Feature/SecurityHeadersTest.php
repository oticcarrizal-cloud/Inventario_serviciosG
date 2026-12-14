<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_security_policy_sets_a_request_nonce_for_inline_scripts_and_styles(): void
    {
        $response = $this->get(route('login'))->assertOk();
        $policy = $response->headers->get('Content-Security-Policy');

        $this->assertMatchesRegularExpression("/script-src 'self' 'nonce-[A-Za-z0-9+\\/=]+'/", $policy);
        $this->assertMatchesRegularExpression("/style-src 'self' 'nonce-[A-Za-z0-9+\\/=]+'/", $policy);
        $this->assertStringContainsString("style-src-attr 'none'", $policy);
        $this->assertStringContainsString("object-src 'none'", $policy);
        $this->assertStringNotContainsString("'unsafe-inline'", $policy);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $policy);
    }

    public function test_inline_tool_form_script_uses_the_csp_nonce(): void
    {
        $admin = User::factory()->administrator()->create();

        $response = $this->actingAs($admin)->get(route('inventory.tools.create'))->assertOk();
        preg_match("/script-src 'self' 'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $matches);

        $this->assertNotEmpty($matches[1] ?? null);
        $response->assertSee('nonce="'.$matches[1].'"', false);
    }

    public function test_report_print_button_does_not_use_an_inline_event_handler(): void
    {
        $admin = User::factory()->administrator()->create();

        $response = $this->actingAs($admin)->get(route('inventory.export', [
            'tipo' => 'general',
            'formato' => 'pdf',
        ]))->assertOk();

        $this->assertDoesNotMatchRegularExpression('/\sonclick\s*=/', $response->getContent());
        $this->assertDoesNotMatchRegularExpression('/\sstyle\s*=/', $response->getContent());
        $this->assertStringContainsString('data-print-report', $response->getContent());
        preg_match("/script-src 'self' 'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $matches);

        $this->assertNotEmpty($matches[1] ?? null);
        $response->assertSee('nonce="'.$matches[1].'"', false);
        $response->assertSee('<style nonce="'.$matches[1].'">', false);
    }
}

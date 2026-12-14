<?php

namespace Tests\Feature;

use Tests\TestCase;

class ProxyUrlTest extends TestCase
{
    public function test_generated_links_use_the_forwarded_https_host(): void
    {
        $this->withHeaders([
            'Host' => 'localhost:8000',
            'X-Forwarded-Host' => 'inventory.example.test',
            'X-Forwarded-Proto' => 'https',
        ])->get('/login')
            ->assertOk()
            ->assertSee('action="https://inventory.example.test/login"', false);
    }
}

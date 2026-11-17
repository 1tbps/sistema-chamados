<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_endereco_principal_leva_ao_login(): void
    {
        $this->get('/')->assertRedirect('/inicio');
        $this->get('/inicio')->assertRedirect(route('login'));
    }

    public function test_verificacao_do_ambiente_so_para_administrador(): void
    {
        $this->get('/status')->assertRedirect(route('login'));
        $this->actingAs(\App\Models\User::factory()->make(['id' => 1]))->get('/status')->assertForbidden();
        $this->actingAs(\App\Models\User::factory()->administrador()->make(['id' => 2]))->get('/status')->assertOk()->assertSee('Verificação do ambiente');
    }
}

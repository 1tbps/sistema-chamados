<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppCelularTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifesto_do_app_usa_nome_e_cor_do_sistema(): void
    {
        Configuracao::definir('aparencia.nome', 'Chamados SMSUB');

        $manifesto = $this->get('/manifest.webmanifest')->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')->json();

        $this->assertSame('Chamados SMSUB', $manifesto['name']);
        $this->assertSame('standalone', $manifesto['display']);
        $this->assertSame('/inicio', $manifesto['start_url']);
        $this->assertMatchesRegularExpression('/^#[0-9A-F]{6}$/', $manifesto['theme_color']);
        foreach ($manifesto['icons'] as $icone) {
            $this->assertFileExists(public_path(ltrim($icone['src'], '/')));
        }
        $this->assertContains('maskable', array_column($manifesto['icons'], 'purpose'));
    }

    public function test_paginas_ligam_o_manifesto_e_o_app_tem_service_worker_e_pagina_sem_conexao(): void
    {
        $this->get('/login')->assertOk()->assertSee('rel="manifest"', false)->assertSee('name="theme-color"', false);
        $this->assertFileExists(public_path('sw.js'));
        $this->assertStringContainsString('offline.html', file_get_contents(public_path('sw.js')));
        $this->assertFileExists(public_path('offline.html'));
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Portal\MeuResumo;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PortalMeuResumoTest extends TestCase
{
    use RefreshDatabase;

    private function chamado(User $quem, string $tipo, string $status = 'aberto'): Chamado
    {
        return Chamado::criarNumerado([
            'assunto' => 'Teste', 'descricao' => 'Teste.',
            'tipo_chamado_id' => TipoChamado::where('nome', $tipo)->value('id'),
            'solicitante_id' => $quem->id, 'aberto_por_id' => $quem->id, 'setor_id' => $quem->setor_id,
            'impede_trabalho' => 'nao', 'prioridade_sugerida' => 'baixa', 'prioridade' => 'baixa',
            'status' => $status, 'origem' => 'portal',
        ]);
    }

    public function test_sem_chamados_nao_mostra_o_cartao(): void
    {
        $maria = User::factory()->create(['setor_id' => Setor::value('id')]);

        Livewire::actingAs($maria)->test(MeuResumo::class)->assertDontSee('Meu resumo');
    }

    public function test_mostra_numeros_e_assuntos_so_da_pessoa(): void
    {
        $setor = Setor::value('id');
        $maria = User::factory()->create(['setor_id' => $setor]);
        $outra = User::factory()->create(['setor_id' => $setor]);
        $this->chamado($maria, 'Impressora');
        $this->chamado($maria, 'Impressora', 'resolvido');
        $this->chamado($maria, 'Internet e rede');
        $this->chamado($outra, 'Computador');

        Livewire::actingAs($maria)->test(MeuResumo::class)
            ->assertSee('Meu resumo')
            ->assertViewHas('total', 3)
            ->assertViewHas('emAndamento', 2)
            ->assertViewHas('resolvidos', 1)
            ->assertViewHas('assuntos', fn ($a) => $a[0]['rotulo'] === 'Impressora' && $a[0]['total'] === 2 && count($a) === 2)
            ->assertViewHas('porMes', fn ($m) => $m->last()['total'] === 3)
            ->assertDontSee('Computador');
    }

    public function test_portal_inclui_o_resumo(): void
    {
        $maria = User::factory()->create(['setor_id' => Setor::value('id')]);
        $this->chamado($maria, 'Impressora');

        $this->actingAs($maria)->get('/portal')->assertOk()->assertSee('Meu resumo');
    }
}

<?php

namespace Tests\Feature;

use App\Livewire\Painel\AtendimentoChamado;
use App\Models\Artigo;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PainelParecidosTest extends TestCase
{
    use RefreshDatabase;

    private User $paula;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->paula = User::factory()->tecnico()->create(['nome' => 'Paula Ramos', 'setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    private function chamado(array $dados): Chamado
    {
        return Chamado::criarNumerado([
            'descricao' => 'Sem detalhes.', 'tipo_chamado_id' => TipoChamado::where('nome', 'Impressora')->value('id'),
            'solicitante_id' => $this->maria->id, 'aberto_por_id' => $this->maria->id, 'setor_id' => $this->maria->setor_id,
            'impede_trabalho' => 'nao', 'prioridade_sugerida' => 'normal', 'prioridade' => 'normal', 'status' => 'aberto', 'origem' => 'portal',
            ...$dados,
        ]);
    }

    public function test_mostra_atendimentos_parecidos_resolvidos_e_artigos(): void
    {
        $this->chamado(['assunto' => 'Impressora CAF: documentos parados na fila', 'status' => 'fechado',
            'atendente_id' => $this->paula->id, 'resolvido_em' => now()->subWeek(), 'solucao' => 'Driver reinstalado e fila limpa.']);
        $this->chamado(['assunto' => 'Impressora sem solução registrada', 'status' => 'fechado']);
        $this->chamado(['assunto' => 'Impressora ainda aberta', 'status' => 'em_atendimento', 'solucao' => 'não deveria aparecer']);
        Artigo::create(['titulo' => 'Reinstalar driver da impressora', 'slug' => 'reinstalar-driver', 'conteudo' => 'Passo a passo interno.',
            'visibilidade' => 'interno', 'situacao' => 'publicado', 'autor_id' => $this->paula->id]);
        $atual = $this->chamado(['assunto' => 'Impressora do 2º andar não imprime', 'descricao' => 'Documentos parados na fila.']);

        Livewire::actingAs($this->paula)->test(AtendimentoChamado::class, ['chamado' => $atual])
            ->assertSee('Atendimentos parecidos')
            ->assertSee('Impressora CAF: documentos parados na fila')
            ->assertSee('Driver reinstalado e fila limpa.')
            ->assertDontSee('Impressora sem solução registrada')
            ->assertDontSee('não deveria aparecer')
            ->assertSee('Reinstalar driver da impressora')
            ->assertSee('Interno TI');
    }

    public function test_usar_como_nota(): void
    {
        $antigo = $this->chamado(['assunto' => 'Impressora travada', 'status' => 'resolvido', 'atendente_id' => $this->paula->id, 'solucao' => 'Toner trocado.']);
        $atual = $this->chamado(['assunto' => 'Impressora travada de novo']);

        Livewire::actingAs($this->paula)->test(AtendimentoChamado::class, ['chamado' => $atual])
            ->call('usarComoNota', $antigo->id)
            ->assertSet('modo', 'nota')
            ->assertSet('texto', "Atendimento parecido #{$antigo->numero} (Paula Ramos): Toner trocado.");
    }
}

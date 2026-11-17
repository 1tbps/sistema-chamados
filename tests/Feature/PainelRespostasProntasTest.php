<?php

namespace Tests\Feature;

use App\Livewire\Painel\AtendimentoChamado;
use App\Livewire\Painel\RespostasProntas;
use App\Models\Chamado;
use App\Models\RespostaPronta;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PainelRespostasProntasTest extends TestCase
{
    use RefreshDatabase;

    private User $carlos;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    public function test_cadastrar_editar_desativar_e_excluir(): void
    {
        $this->actingAs($this->maria)->get('/painel/respostas-prontas')->assertForbidden();
        $this->actingAs($this->carlos)->get('/painel/respostas-prontas')->assertOk()->assertSee('Nenhuma resposta pronta ainda');

        $tela = Livewire::actingAs($this->carlos)->test(RespostasProntas::class)
            ->call('nova')->call('salvar')->assertHasErrors(['titulo', 'corpo'])
            ->set('titulo', 'Reiniciar e testar')->set('corpo', 'Olá, {nome}! Pode reiniciar?')
            ->call('salvar')->assertHasNoErrors()->assertSee('Reiniciar e testar');

        $r = RespostaPronta::firstOrFail();
        $this->assertSame($this->carlos->id, $r->criado_por_id);

        $tela->call('editar', $r->id)->set('titulo', 'Reiniciar o computador')->call('salvar')->assertSee('Reiniciar o computador');
        $tela->call('alternarAtivo', $r->id)->assertSee('desativada');
        $this->assertFalse($r->fresh()->ativo);
        $tela->call('excluir', $r->id);
        $this->assertSame(0, RespostaPronta::count());
    }

    public function test_inserir_resposta_pronta_troca_os_marcadores(): void
    {
        $impressora = TipoChamado::where('nome', 'Impressora')->value('id');
        $chamado = Chamado::criarNumerado([
            'assunto' => 'Impressora não imprime', 'descricao' => 'Fila travada.', 'tipo_chamado_id' => $impressora,
            'solicitante_id' => $this->maria->id, 'aberto_por_id' => $this->maria->id, 'setor_id' => $this->maria->setor_id,
            'impede_trabalho' => 'nao', 'prioridade_sugerida' => 'normal', 'prioridade' => 'normal', 'status' => 'aberto', 'origem' => 'portal',
        ]);
        $geral = RespostaPronta::create(['titulo' => 'Geral', 'corpo' => 'Texto geral', 'criado_por_id' => $this->carlos->id]);
        $daImpressora = RespostaPronta::create(['titulo' => 'Impressora: fila limpa', 'tipo_chamado_id' => $impressora, 'criado_por_id' => $this->carlos->id,
            'corpo' => 'Olá, {nome}! Chamado #{numero} do {setor}. {tecnico}, da TI']);
        RespostaPronta::create(['titulo' => 'Desativada', 'corpo' => 'x', 'ativo' => false, 'criado_por_id' => $this->carlos->id]);

        Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $chamado])
            ->assertSeeInOrder(['Impressora: fila limpa', 'Geral'])
            ->assertDontSee('Desativada')
            ->set('modo', 'nota')
            ->call('usarResposta', $daImpressora->id)
            ->assertSet('modo', 'resposta')
            ->assertSet('texto', "Olá, Maria! Chamado #{$chamado->numero} do CAF. Carlos, da TI")
            ->call('usarResposta', $geral->id)
            ->assertSet('texto', "Olá, Maria! Chamado #{$chamado->numero} do CAF. Carlos, da TI\n\nTexto geral");
    }
}

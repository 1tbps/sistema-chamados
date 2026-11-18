<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoArtigo;
use App\Livewire\Painel\BaseConhecimento;
use App\Livewire\Portal\AbrirChamado;
use App\Models\Artigo;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BaseConhecimentoTest extends TestCase
{
    use RefreshDatabase;

    private User $tecnico;

    private User $coordenador;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        $ti = Setor::where('sigla', 'NGTI')->value('id');
        $this->tecnico = User::factory()->tecnico()->create(['nome' => 'Paula Ramos', 'setor_id' => $ti]);
        $this->coordenador = User::factory()->create(['nome' => 'Coord', 'perfil' => Perfil::Coordenador, 'setor_id' => $ti]);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    private function escrever(User $quem, string $acao, array $campos = [])
    {
        $tela = Livewire::actingAs($quem)->test(BaseConhecimento::class)->call('novo')
            ->set('titulo', 'Impressora não imprime ou fila travada')
            ->set('tipoId', TipoChamado::where('nome', 'Impressora')->value('id'))
            ->set('palavrasChave', 'Impressora, imprimir; fila, toner, impressora')
            ->set('conteudo', "1. Confira se está ligada.\n2. Cancele a fila.");
        foreach ($campos as $k => $v) {
            $tela->set($k, $v);
        }

        return $tela->call('salvar', $acao);
    }

    public function test_tecnico_envia_para_aprovacao_e_coordenador_publica(): void
    {
        $this->actingAs($this->maria)->get('/painel/base-de-conhecimento')->assertForbidden();
        $this->actingAs($this->tecnico)->get('/painel/base-de-conhecimento')->assertOk();

        $this->escrever($this->tecnico, 'publicar')->assertHasNoErrors()->assertSee('Enviado para aprovação');
        $artigo = Artigo::firstOrFail();
        $this->assertSame(SituacaoArtigo::AguardandoAprovacao, $artigo->situacao);
        $this->assertSame('impressora, imprimir, fila, toner', $artigo->palavras_chave);
        $this->assertSame('impressora-nao-imprime-ou-fila-travada', $artigo->slug);

        // Ainda não aparece no portal.
        $this->actingAs($this->maria)->get('/base')->assertDontSee('Impressora não imprime');

        Livewire::actingAs($this->coordenador)->test(BaseConhecimento::class)
            ->assertSee('Para aprovar (1)')
            ->call('editar', $artigo->id)->call('salvar', 'publicar')->assertSee('Artigo publicado.');

        $artigo->refresh();
        $this->assertSame(SituacaoArtigo::Publicado, $artigo->situacao);
        $this->assertSame($this->coordenador->id, $artigo->aprovado_por_id);

        $this->actingAs($this->maria)->get('/base')->assertSee('Impressora não imprime');
        $this->actingAs($this->maria)->get('/base/'.$artigo->slug)->assertOk()->assertSee('<ol>', false)->assertSee('Cancele a fila');
        $this->assertSame(1, $artigo->fresh()->visualizacoes);
    }

    public function test_artigo_interno_e_rascunho_nao_aparecem_no_portal(): void
    {
        $this->escrever($this->coordenador, 'publicar', ['visibilidade' => 'interno', 'titulo' => 'Reinstalar driver no servidor']);
        $this->escrever($this->coordenador, 'rascunho', ['titulo' => 'Rascunho secreto']);
        $interno = Artigo::firstWhere('titulo', 'Reinstalar driver no servidor');

        $this->actingAs($this->maria)->get('/base')->assertDontSee('Reinstalar driver')->assertDontSee('Rascunho secreto');
        $this->actingAs($this->maria)->get('/base/'.$interno->slug)->assertNotFound();
        $this->actingAs($this->maria)->get('/base?q=driver')->assertDontSee('Reinstalar driver');
    }

    public function test_palavras_chave_ajudam_a_sugerir_no_portal(): void
    {
        $this->escrever($this->coordenador, 'publicar', ['titulo' => 'Papel enroscado', 'conteudo' => '1. Abra a tampa e retire o papel.', 'palavrasChave' => 'atolado, enroscou']);

        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->set('assunto', 'folha atolado')
            ->assertSee('Papel enroscado');
    }

    public function test_salvar_solucao_do_chamado_na_base_e_arquivar(): void
    {
        $chamado = Chamado::criarNumerado([
            'assunto' => 'Impressora do 2º andar parada', 'descricao' => 'x', 'tipo_chamado_id' => TipoChamado::where('nome', 'Impressora')->value('id'),
            'solicitante_id' => $this->maria->id, 'aberto_por_id' => $this->maria->id, 'setor_id' => $this->maria->setor_id,
            'impede_trabalho' => 'nao', 'prioridade_sugerida' => 'normal', 'prioridade' => 'normal', 'status' => 'resolvido',
            'solucao' => 'Driver reinstalado no servidor.', 'origem' => 'portal',
        ]);
        $this->actingAs($this->tecnico)->get('/painel/chamados/'.$chamado->numero)->assertSee('Salvar esta solução na base');

        Livewire::actingAs($this->tecnico)->withQueryParams(['do_chamado' => $chamado->numero])->test(BaseConhecimento::class)
            ->assertSet('titulo', 'Impressora do 2º andar parada')
            ->assertSet('visibilidade', 'interno')
            ->assertSet('conteudo', 'Driver reinstalado no servidor.')
            ->call('salvar', 'rascunho')->assertHasNoErrors();

        $artigo = Artigo::firstOrFail();
        $this->assertSame($chamado->id, $artigo->chamado_origem_id);
        $this->actingAs($this->tecnico)->get('/painel/chamados/'.$chamado->numero)->assertDontSee('Salvar esta solução na base');

        Livewire::actingAs($this->tecnico)->test(BaseConhecimento::class)->call('arquivar', $artigo->id)->assertForbidden();
        Livewire::actingAs($this->coordenador)->test(BaseConhecimento::class)->call('arquivar', $artigo->id);
        $this->assertSame(SituacaoArtigo::Arquivado, $artigo->fresh()->situacao);
    }

    public function test_enderecos_soltos_viram_links_com_interrogacao(): void
    {
        $html = fn (string $t) => \App\Models\Artigo::markdownParaHtml($t);

        // O "?" no fim faz parte do endereço; aspas e ponto final não.
        $this->assertStringContainsString('href="http://portalsdwan.prodam:1000/login?"',
            $html('Entre na página "http://portalsdwan.prodam:1000/login?" coloque usuário e senha.'));
        $this->assertStringContainsString('href="http://portalsdwan.prodam:1000/login?">http://portalsdwan.prodam:1000/login?</a> coloque',
            $html('Entre na página http://portalsdwan.prodam:1000/login? coloque'));
        $this->assertStringContainsString('href="https://exemplo.gov.br/a?b=1">https://exemplo.gov.br/a?b=1</a>.',
            $html('Veja https://exemplo.gov.br/a?b=1.'));
        $this->assertStringContainsString('href="http://www.prodam.sp.gov.br">www.prodam.sp.gov.br</a>,',
            $html('Site www.prodam.sp.gov.br, depois'));
        $this->assertStringContainsString('href="http://intranet/x">http://intranet/x</a>)', $html('(veja http://intranet/x)'));

        // Links com nome e trechos de código continuam como estão.
        $this->assertStringContainsString('href="http://portal:1000/login?">Portal SD-WAN</a>',
            $html('[Portal SD-WAN](http://portal:1000/login?)'));
        $this->assertStringContainsString('<code>http://nao-link?</code>', $html('Digite `http://nao-link?` no campo'));
        $this->assertStringNotContainsString('href="javascript', $html('javascript:alert(1) e <javascript:alert(1)>'));
    }
}

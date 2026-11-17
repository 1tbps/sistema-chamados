<?php

namespace Tests\Feature;

use App\Enums\StatusChamado;
use App\Enums\TipoMensagem;
use App\Livewire\Painel\AtendimentoChamado;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class MesclarTest extends TestCase
{
    use RefreshDatabase;

    private User $carlos;

    private User $maria;

    private User $joao;

    protected function setUp(): void
    {
        parent::setUp();
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => Setor::where('sigla', 'NGTI')->value('id')]);
        $caf = Setor::where('sigla', 'CAF')->value('id');
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => $caf]);
        $this->joao = User::factory()->create(['nome' => 'João Lima', 'setor_id' => $caf]);
    }

    private function chamado(User $quem, string $assunto, array $dados = []): Chamado
    {
        return Chamado::criarNumerado([
            'assunto' => $assunto, 'descricao' => 'Sem internet no 2º andar.', 'tipo_chamado_id' => TipoChamado::where('nome', 'Internet e rede')->value('id'),
            'solicitante_id' => $quem->id, 'aberto_por_id' => $quem->id, 'setor_id' => $quem->setor_id,
            'impede_trabalho' => 'sim', 'prioridade_sugerida' => 'urgente', 'prioridade' => 'urgente', 'status' => 'aberto', 'origem' => 'portal',
            ...$dados,
        ]);
    }

    public function test_mesclar_repetido_no_principal(): void
    {
        Notification::fake();
        $principal = $this->chamado($this->maria, 'Sem internet na CAF');
        $repetido = $this->chamado($this->joao, 'Internet caiu');

        Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $repetido])
            ->set('mesclando', true)->set('mesclarCom', '#'.$principal->numero)->call('mesclar')
            ->assertHasNoErrors()
            ->assertSee('Juntado ao')
            ->assertSee('#'.$repetido->numero.' juntado ao #'.$principal->numero.' por Carlos Teixeira');

        $repetido->refresh();
        $this->assertSame($principal->id, $repetido->mesclado_em_id);
        $this->assertSame(StatusChamado::Fechado, $repetido->status);
        $nota = $principal->mensagens()->first();
        $this->assertSame(TipoMensagem::NotaInterna, $nota->tipo);
        $this->assertStringContainsString('João Lima', $nota->corpo);
        Notification::assertSentTo($this->joao, Aviso::class, fn ($a) => $a->tipo === 'mesclado');

        // João vê o aviso, mas não o chamado da Maria.
        $this->actingAs($this->joao)->get('/meus-chamados/'.$repetido->numero)->assertSee('junto com outro chamado igual');
        $this->actingAs($this->joao)->get('/meus-chamados/'.$principal->numero)->assertNotFound();
        $this->actingAs($this->carlos)->get('/painel/chamados/'.$principal->numero)->assertSee('Juntados a este');

        // Ao resolver o principal, o João também é avisado.
        Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $principal])
            ->set('solucao', 'Switch do 2º andar reiniciado.')->call('resolver');
        Notification::assertSentTo($this->joao, Aviso::class, fn ($a) => $a->tipo === 'resolvido' && str_contains($a->texto, $principal->numero));
        Notification::assertSentTo($this->maria, Aviso::class, fn ($a) => $a->tipo === 'resolvido');
    }

    public function test_nao_mescla_em_chamado_invalido(): void
    {
        $a = $this->chamado($this->maria, 'A');
        $fechado = $this->chamado($this->joao, 'Fechado', ['status' => 'fechado']);

        $tela = Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $a]);
        $tela->set('mesclarCom', '2099-9999')->call('mesclar')->assertHasErrors('mesclarCom');
        $tela->set('mesclarCom', $a->numero)->call('mesclar')->assertHasErrors('mesclarCom');
        $tela->set('mesclarCom', $fechado->numero)->call('mesclar')->assertHasErrors('mesclarCom');
        $this->assertNull($a->fresh()->mesclado_em_id);
    }

    public function test_juntados_em_cadeia_passam_para_o_novo_principal(): void
    {
        $a = $this->chamado($this->maria, 'A');
        $b = $this->chamado($this->joao, 'B');
        $c = $this->chamado($this->joao, 'C');

        Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $c])->set('mesclarCom', $b->numero)->call('mesclar');
        Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $b])->set('mesclarCom', $a->numero)->call('mesclar');

        $this->assertSame($a->id, $c->fresh()->mesclado_em_id);
        $this->assertSame($a->id, $b->fresh()->mesclado_em_id);
    }
}

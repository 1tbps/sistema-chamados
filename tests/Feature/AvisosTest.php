<?php

namespace Tests\Feature;

use App\Livewire\Painel\AtendimentoChamado;
use App\Livewire\Painel\Cadastros;
use App\Livewire\Portal\AbrirChamado;
use App\Livewire\Portal\AcompanharChamado;
use App\Livewire\Sininho;
use App\Models\Chamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class AvisosTest extends TestCase
{
    use RefreshDatabase;

    private User $carlos;

    private User $paula;

    private User $maria;

    protected function setUp(): void
    {
        parent::setUp();
        $ti = Setor::where('sigla', 'NGTI')->value('id');
        $this->carlos = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => $ti]);
        $this->paula = User::factory()->tecnico()->create(['nome' => 'Paula Ramos', 'setor_id' => $ti]);
        $this->maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
    }

    private function abrirChamado(): Chamado
    {
        Livewire::actingAs($this->maria)->test(AbrirChamado::class)
            ->call('escolherTipo', TipoChamado::where('nome', 'Impressora')->value('id'))
            ->set('assunto', 'Impressora não imprime')->set('descricao', 'Documentos parados na fila.')
            ->call('escolherImpede', 'sim')->call('enviar')->assertHasNoErrors();

        return Chamado::latest('id')->firstOrFail();
    }

    public function test_fluxo_completo_de_avisos(): void
    {
        Notification::fake();
        $chamado = $this->abrirChamado();

        // Chamado novo: a equipe é avisada pelo sininho, a Maria não.
        Notification::assertSentTo([$this->carlos, $this->paula], Aviso::class, fn ($a, $canais) => $a->tipo === 'chamado_aberto' && $canais === ['database']);
        Notification::assertNotSentTo($this->maria, Aviso::class);

        // Carlos responde: Maria recebe sininho + e-mail; nota interna não avisa ninguém.
        $tela = Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $chamado]);
        $tela->set('modo', 'nota')->set('texto', 'Ver o driver')->call('enviar');
        Notification::assertNotSentTo($this->maria, Aviso::class, fn ($a) => $a->tipo === 'resposta_ti');
        $tela->set('modo', 'resposta')->set('texto', 'Pode testar de novo?')->set('depois', 'aguardar')->call('enviar');
        Notification::assertSentTo($this->maria, Aviso::class, fn ($a, $canais) => $a->tipo === 'resposta_ti' && in_array('mail', $canais) && str_contains($a->texto, 'Pode testar de novo?'));

        // Maria responde: só o atendente (Carlos) é avisado.
        Livewire::actingAs($this->maria)->test(AcompanharChamado::class, ['chamado' => $chamado])->set('resposta', 'Ainda não imprime.')->call('responder');
        Notification::assertSentTo($this->carlos, Aviso::class, fn ($a) => $a->tipo === 'resposta_funcionario');
        Notification::assertNotSentTo($this->paula, Aviso::class, fn ($a) => $a->tipo === 'resposta_funcionario');

        // Transferido para a Paula; depois resolvido: Maria recebe o pedido de confirmação.
        $tela = Livewire::actingAs($this->carlos)->test(AtendimentoChamado::class, ['chamado' => $chamado]);
        $tela->set('transferirPara', $this->paula->id)->call('transferir');
        Notification::assertSentTo($this->paula, Aviso::class, fn ($a) => $a->tipo === 'atribuido');
        $tela->set('solucao', 'Driver reinstalado.')->call('resolver');
        Notification::assertSentTo($this->maria, Aviso::class, fn ($a, $canais) => $a->tipo === 'resolvido' && in_array('mail', $canais));
    }

    public function test_email_do_aviso_vai_para_o_email_para_avisos(): void
    {
        Notification::fake();
        // Conta da rede sem e-mail real: o login (d…@rede.sp) não recebe mensagens.
        $ad = User::factory()->create(['email' => 'd9@rede.sp', 'usuario_ad' => 'd9@rede.sp', 'tipo_conta' => \App\Enums\TipoConta::Ad]);
        $ad->notify(new Aviso('Oi', 'Texto', '/portal', email: true));
        Notification::assertSentTo($ad, Aviso::class, fn ($a, $canais) => $canais === ['database']);

        $ad->update(['email_aviso' => 'd9@smsub.prefeitura.sp.gov.br']);
        $ad->notify(new Aviso('Oi', 'Texto', '/portal', email: true));
        Notification::assertSentTo($ad, Aviso::class, fn ($a, $canais) => in_array('mail', $canais));
        $this->assertSame('d9@smsub.prefeitura.sp.gov.br', $ad->routeNotificationForMail());

        // Conta com e-mail de verdade continua recebendo nele.
        $this->assertSame($this->maria->email, $this->maria->emailParaAvisos());
    }

    public function test_sininho_mostra_e_marca_como_lido(): void
    {
        $chamado = $this->abrirChamado();
        $this->assertSame(1, $this->carlos->unreadNotifications()->count());

        Livewire::actingAs($this->carlos)->test(Sininho::class)
            ->assertSee('Novo chamado #'.$chamado->numero)
            ->assertSee('Avisos (1 não lidos)');

        $aviso = $this->carlos->notifications()->first();
        $this->actingAs($this->carlos)->get(route('avisos.abrir', $aviso->id))->assertRedirect(route('painel.chamado', $chamado));
        $this->assertSame(0, $this->carlos->unreadNotifications()->count());

        // Ninguém abre aviso de outra pessoa.
        $this->actingAs($this->paula)->get(route('avisos.abrir', $aviso->id))->assertNotFound();
    }

    public function test_sininho_dispara_alerta_so_para_aviso_novo_e_uma_vez(): void
    {
        // Ao abrir a tela não alerta o que já estava lá.
        $this->carlos->notify(new Aviso('Antigo', 'Já estava lá', '/painel'));
        $this->actingAs($this->carlos);
        $sininho = Livewire::test(Sininho::class)->assertNotDispatched('avisos-novos');

        $this->travel(2)->seconds();
        $this->carlos->notify(new Aviso('Novo chamado #2026-9999', 'Maria: impressora', '/painel', tipo: 'chamado_aberto', prioridade: 'urgente'));
        $sininho->call('$refresh')->assertDispatched('avisos-novos', fn ($nome, $params) => count($params['avisos']) === 1
            && $params['avisos'][0]['titulo'] === 'Novo chamado #2026-9999'
            && $params['avisos'][0]['prioridade'] === 'urgente');

        // Na próxima conferência (ou em outra página) não repete.
        $sininho->call('$refresh')->assertNotDispatched('avisos-novos');
        Livewire::test(Sininho::class)->assertNotDispatched('avisos-novos');
    }

    public function test_testar_alerta_so_para_administrador(): void
    {
        $admin = User::factory()->create(['perfil' => 'administrador', 'setor_id' => $this->carlos->setor_id]);
        $this->actingAs($admin);
        Livewire::test(Sininho::class)->assertSee('Testar alerta')
            ->call('testarAlerta', true)
            ->assertDispatched('avisos-novos', fn ($nome, $params) => $params['avisos'][0]['prioridade'] === 'urgente')
            ->assertSee('Novo chamado #TESTE (urgente)');

        $this->actingAs($this->carlos);
        Livewire::test(Sininho::class)->assertDontSee('Testar alerta')->call('testarAlerta')->assertForbidden();
    }

    public function test_comando_testar_aviso(): void
    {
        $this->artisan('chamados:testar-aviso', ['email' => $this->maria->email])->assertSuccessful();
        $this->assertSame('Aviso de teste', $this->maria->notifications()->first()->data['titulo']);
        $this->artisan('chamados:testar-aviso', ['email' => 'ninguem@exemplo.com'])->assertFailed();
    }

    public function test_cadastro_pendente_e_aprovado(): void
    {
        Notification::fake();
        $novo = User::factory()->pendente()->create(['nome' => 'João Lima', 'setor_id' => null]);
        $this->actingAs($novo)->post('/primeiro-acesso', ['setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
        Notification::assertSentTo($this->carlos, Aviso::class, fn ($a) => $a->tipo === 'cadastro_pendente' && str_contains($a->texto, 'João Lima'));

        Livewire::actingAs($this->carlos)->test(Cadastros::class)->call('aprovar', $novo->id);
        Notification::assertSentTo($novo, Aviso::class, fn ($a, $canais) => $a->tipo === 'cadastro_aprovado' && in_array('mail', $canais));
    }

    public function test_email_em_portugues(): void
    {
        $chamado = $this->abrirChamado();
        $mail = (new Aviso('A TI respondeu o chamado #'.$chamado->numero, 'Carlos: pode testar?', route('portal.chamado', $chamado), email: true))->toMail($this->maria);

        $this->assertSame('Olá, Maria!', $mail->greeting);
        $this->assertStringContainsString('A TI respondeu o chamado', $mail->subject);
        $this->assertSame('Abrir no sistema', $mail->actionText);
    }
}

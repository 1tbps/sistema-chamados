<?php

namespace Tests\Feature;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Livewire\Painel\Cadastros;
use App\Livewire\Painel\Configuracoes\Pessoas;
use App\Models\Configuracao;
use App\Models\Setor;
use App\Models\User;
use App\Support\DominiosCorporativos;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PessoasECadastrosTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $tecnico;

    protected function setUp(): void
    {
        parent::setUp();
        $ti = Setor::where('sigla', 'NGTI')->value('id');
        $this->admin = User::factory()->administrador()->create(['nome' => 'Fernando', 'setor_id' => $ti]);
        $this->tecnico = User::factory()->tecnico()->create(['nome' => 'Carlos Teixeira', 'setor_id' => $ti]);
    }

    public function test_tecnico_aprova_e_recusa_cadastros_pendentes(): void
    {
        $caf = Setor::where('sigla', 'CAF')->value('id');
        $maria = User::factory()->pendente()->create(['nome' => 'Maria Souza', 'setor_id' => $caf]);
        $joao = User::factory()->pendente()->create(['nome' => 'João Lima', 'setor_id' => $caf]);

        $this->actingAs($this->tecnico)->get('/painel/fila')->assertSee('Cadastros pendentes');
        $this->actingAs($this->tecnico)->get('/painel/cadastros')->assertOk()->assertSee('Maria Souza')->assertSee('João Lima');

        Livewire::actingAs($this->tecnico)->test(Cadastros::class)
            ->call('aprovar', $maria->id)->assertSee('Acesso de Maria Souza liberado como funcionário.')
            ->set('recusando', $joao->id)->call('recusar')->assertHasErrors('motivo')
            ->set('motivo', 'Sem vínculo com a Subprefeitura')->call('recusar')->assertSee('Cadastro de João Lima recusado.');

        $maria->refresh();
        $this->assertSame(SituacaoCadastro::Ativo, $maria->situacao);
        $this->assertSame($this->tecnico->id, $maria->aprovado_por_id);
        $this->assertSame(SituacaoCadastro::Recusado, $joao->fresh()->situacao);

        // Maria entra no portal; João recebe o motivo e é desconectado.
        $this->actingAs($maria)->get('/portal')->assertOk();
        $this->actingAs($joao->fresh())->get('/portal')->assertRedirect('/login')->assertSessionHas('erro', fn ($m) => str_contains($m, 'Sem vínculo'));
    }

    public function test_funcionario_nao_ve_cadastros(): void
    {
        $func = User::factory()->create(['setor_id' => Setor::where('sigla', 'CAF')->value('id')]);
        $this->actingAs($func)->get('/painel/cadastros')->assertForbidden();
    }

    public function test_promover_a_tecnico_e_proteger_o_ultimo_admin(): void
    {
        $maria = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);

        $this->actingAs($this->tecnico)->get('/painel/configuracoes/pessoas')->assertForbidden();
        $this->actingAs($this->admin)->get('/painel/configuracoes/pessoas')->assertOk()->assertSee('Carlos Teixeira');

        Livewire::actingAs($this->admin)->test(Pessoas::class)
            ->set('filtro', 'todos')->set('busca', 'maria')->assertSee('Maria Souza')
            ->call('mudarPerfil', $maria->id, 'tecnico')->assertSee('Maria Souza agora é Técnico.')
            ->call('mudarPerfil', $this->admin->id, 'tecnico')->assertSee('Você não pode mudar o seu próprio perfil')
            ->call('alternarAtivo', $this->admin->id)->assertSee('Você não pode desativar a sua própria conta');

        $this->assertSame(Perfil::Tecnico, $maria->fresh()->perfil);
        $this->assertSame(Perfil::Administrador, $this->admin->fresh()->perfil);
        $this->actingAs($maria->fresh())->get('/painel/fila')->assertOk();
    }

    public function test_busca_acha_funcionario_mesmo_no_filtro_da_equipe(): void
    {
        $nova = User::factory()->create(['nome' => 'Agnaldo Kussaba', 'email' => 'd726934@rede.sp', 'usuario_ad' => 'd726934@rede.sp', 'perfil' => Perfil::Funcionario]);

        Livewire::actingAs($this->admin)->test(Pessoas::class)
            ->assertDontSee('Agnaldo Kussaba')
            ->set('busca', 'd726934')->assertSee('Agnaldo Kussaba')
            ->set('busca', 'agnaldo')->assertSee('Agnaldo Kussaba');
        $this->assertSame(Perfil::Funcionario, $nova->fresh()->perfil);
    }

    public function test_admin_edita_cadastro(): void
    {
        $caf = (string) Setor::where('sigla', 'CAF')->value('id');
        $local = User::factory()->create(['nome' => 'Ana', 'email' => 'ana', 'tipo_conta' => \App\Enums\TipoConta::Local]);
        User::factory()->create(['email' => 'ocupado']);

        $tela = Livewire::actingAs($this->admin)->test(Pessoas::class)->call('editar', $local->id)
            ->assertSet('editNome', 'Ana')->assertSee('Editar cadastro de Ana')
            ->set('editEmail', 'ocupado')->call('salvarEdicao')->assertHasErrors('editEmail')
            ->set('editNome', 'Ana Paula')->set('editEmail', ' ASilva ')->set('editSetor', $caf)->set('editRamal', '1234')
            ->call('salvarEdicao')->assertHasNoErrors()->assertSet('editandoId', null);
        $local->refresh();
        $this->assertSame(['Ana Paula', 'asilva', 'CAF', '1234'], [$local->nome, $local->email, $local->setor->sigla, $local->ramal]);

        // Conta da rede: nome e e-mail não mudam por aqui, setor sim.
        $ad = User::factory()->create(['nome' => 'Do AD', 'email' => 'd1@rede.sp', 'tipo_conta' => \App\Enums\TipoConta::Ad]);
        Livewire::actingAs($this->admin)->test(Pessoas::class)->call('editar', $ad->id)
            ->set('editNome', 'Outro')->set('editEmail', 'x@y.com')->set('editSetor', $caf)->call('salvarEdicao')->assertHasNoErrors();
        $ad->refresh();
        $this->assertSame(['Do AD', 'd1@rede.sp', 'CAF'], [$ad->nome, $ad->email, $ad->setor->sigla]);

        // E-mail para avisos: a TI preenche o e-mail real de quem entra pela rede.
        $ad->update(['usuario_ad' => 'd1@rede.sp']);
        $this->assertNull($ad->fresh()->emailParaAvisos());
        Livewire::actingAs($this->admin)->test(Pessoas::class)->set('busca', 'Do AD')->assertSee('Sem e-mail para avisos')->call('editar', $ad->id)
            ->set('editEmailAviso', 'nao-e-email')->call('salvarEdicao')->assertHasErrors('editEmailAviso')
            ->set('editEmailAviso', ' Do.AD@SMSUB.prefeitura.sp.gov.br ')->call('salvarEdicao')->assertHasNoErrors();
        $ad->refresh();
        $this->assertSame(['d1@rede.sp', 'do.ad@smsub.prefeitura.sp.gov.br'], [$ad->email, $ad->emailParaAvisos()]);
        $this->assertSame('do.ad@smsub.prefeitura.sp.gov.br', $ad->routeNotificationForMail());

        Livewire::actingAs($this->tecnico)->test(Pessoas::class)->assertForbidden();
    }

    public function test_admin_troca_o_usuario_da_rede(): void
    {
        config(['chamados.ad.dominio' => 'rede.sp']);
        $caf = Setor::where('sigla', 'CAF')->value('id');
        $pedro = User::factory()->tecnico()->create(['nome' => 'Pedro', 'email' => 'x562757@rede.sp', 'usuario_ad' => 'x562757@rede.sp', 'setor_id' => $caf, 'tipo_conta' => \App\Enums\TipoConta::Ad]);
        $outro = User::factory()->create(['email' => 'd111111@rede.sp', 'usuario_ad' => 'd111111@rede.sp', 'tipo_conta' => \App\Enums\TipoConta::Ad]);

        $tela = Livewire::actingAs($this->admin)->test(Pessoas::class)->call('editar', $pedro->id)
            ->assertSet('editUsuarioAd', 'x562757@rede.sp')->assertSee('Usuário da rede')->assertDontSee('É a identidade da conta')
            ->set('editUsuarioAd', 'D111111')->call('salvarEdicao')->assertHasErrors('editUsuarioAd')
            ->set('editUsuarioAd', 'tem espaço')->call('salvarEdicao')->assertHasErrors('editUsuarioAd')
            ->set('editUsuarioAd', ' REDE\\D959888 ')->call('salvarEdicao')->assertHasNoErrors();
        $pedro->refresh();
        // o e-mail era o próprio login: acompanha a troca; perfil e histórico ficam na mesma conta
        $this->assertSame(['d959888@rede.sp', 'd959888@rede.sp', Perfil::Tecnico], [$pedro->usuario_ad, $pedro->email, $pedro->perfil]);

        // e-mail real do AD não é trocado junto com o login
        $ana = User::factory()->create(['email' => 'ana@smsub.prefeitura.sp.gov.br', 'usuario_ad' => 'x1@rede.sp', 'setor_id' => $caf, 'tipo_conta' => \App\Enums\TipoConta::Ad]);
        Livewire::actingAs($this->admin)->test(Pessoas::class)->call('editar', $ana->id)
            ->set('editUsuarioAd', 'd2')->call('salvarEdicao')->assertHasNoErrors();
        $this->assertSame(['d2@rede.sp', 'ana@smsub.prefeitura.sp.gov.br'], [$ana->fresh()->usuario_ad, $ana->fresh()->email]);

        // conta local não tem o campo
        $local = User::factory()->create(['email' => 'bia', 'tipo_conta' => \App\Enums\TipoConta::Local]);
        Livewire::actingAs($this->admin)->test(Pessoas::class)->call('editar', $local->id)->assertDontSee('Usuário da rede');
    }

    public function test_pessoa_edita_os_proprios_dados(): void
    {
        $caf = Setor::where('sigla', 'CAF')->value('id');
        $maria = User::factory()->create(['nome' => 'Maria', 'tipo_conta' => \App\Enums\TipoConta::Corporativa, 'setor_id' => $caf]);
        $this->actingAs($maria)->get('/meus-dados')->assertOk()->assertSee('Meus dados');
        $this->actingAs($maria)->post('/meus-dados', ['nome' => 'Maria Souza', 'setor_id' => $caf, 'ramal' => ' 4321 '])
            ->assertRedirect(route('meus-dados'));
        $maria->refresh();
        $this->assertSame(['Maria Souza', $caf, '4321'], [$maria->nome, $maria->setor_id, $maria->ramal]);
        $this->actingAs($maria)->post('/meus-dados', ['nome' => '', 'setor_id' => $caf])->assertSessionHasErrors('nome');

        $ad = User::factory()->create(['nome' => 'Do AD', 'tipo_conta' => \App\Enums\TipoConta::Ad, 'setor_id' => $caf]);
        $this->actingAs($ad)->post('/meus-dados', ['nome' => 'Outro', 'setor_id' => $caf])->assertSessionHasErrors('nome');
        $this->actingAs($ad)->post('/meus-dados', ['setor_id' => $caf, 'ramal' => '99'])->assertSessionHasNoErrors();
        $this->assertSame(['Do AD', '99'], [$ad->fresh()->nome, $ad->fresh()->ramal]);

        // A própria pessoa informa (ou apaga) o e-mail para avisos.
        $this->actingAs($ad)->post('/meus-dados', ['setor_id' => $caf, 'email_aviso' => 'errado'])->assertSessionHasErrors('email_aviso');
        $this->actingAs($ad)->post('/meus-dados', ['setor_id' => $caf, 'email_aviso' => ' Eu@SMSUB.prefeitura.sp.gov.br '])->assertSessionHasNoErrors();
        $this->assertSame('eu@smsub.prefeitura.sp.gov.br', $ad->fresh()->email_aviso);
        $this->actingAs($ad)->get('/meus-dados')->assertSee('vão para eu@smsub.prefeitura.sp.gov.br');
        $this->actingAs($ad)->post('/meus-dados', ['setor_id' => $caf, 'email_aviso' => ''])->assertSessionHasNoErrors();
        $this->assertNull($ad->fresh()->email_aviso);
    }

    public function test_desativar_e_reativar(): void
    {
        Livewire::actingAs($this->admin)->test(Pessoas::class)
            ->call('alternarAtivo', $this->tecnico->id)->assertSee('desativado');
        $this->assertSame(SituacaoCadastro::Desativado, $this->tecnico->fresh()->situacao);
        $this->actingAs($this->tecnico->fresh())->get('/painel/fila')->assertRedirect('/login');

        Livewire::actingAs($this->admin)->test(Pessoas::class)->call('alternarAtivo', $this->tecnico->id);
        $this->assertSame(SituacaoCadastro::Ativo, $this->tecnico->fresh()->situacao);
    }

    public function test_dominios_e_ramal_da_ti(): void
    {
        Livewire::actingAs($this->admin)->test(Pessoas::class)
            ->set('novoDominio', '@SMSUB.prefeitura.sp.gov.br')->call('adicionarDominio')->assertHasNoErrors()
            ->set('novoDominio', 'gmail.com')->call('adicionarDominio')->assertHasErrors('novoDominio')
            ->set('novoDominio', 'não é domínio')->call('adicionarDominio')->assertHasErrors('novoDominio')
            ->set('ramalTi', '2050')->call('salvarRamal');

        $this->assertSame(['smsub.prefeitura.sp.gov.br'], DominiosCorporativos::todos());
        $this->assertSame('2050', Configuracao::valor('contato.ramal_ti'));
        $this->get('/sair');
        auth()->logout();
        $this->get('/login')->assertSee('ramal 2050');

        Livewire::actingAs($this->admin)->test(Pessoas::class)->call('removerDominio', 'smsub.prefeitura.sp.gov.br');
        $this->assertSame([], DominiosCorporativos::todos());
    }

    public function test_admin_aprova_ja_escolhendo_o_perfil(): void
    {
        $caf = Setor::where('sigla', 'CAF')->value('id');
        $novo = User::factory()->pendente()->create(['nome' => 'Rita Gomes', 'setor_id' => $caf]);

        Livewire::actingAs($this->admin)->test(Cadastros::class)
            ->assertSee('Como técnico')
            ->set('perfis.'.$novo->id, 'tecnico')
            ->call('aprovar', $novo->id)
            ->assertSee('Acesso de Rita Gomes liberado como técnico.');

        $this->assertSame(Perfil::Tecnico, $novo->fresh()->perfil);
        $this->assertSame(SituacaoCadastro::Ativo, $novo->fresh()->situacao);
    }

    public function test_tecnico_so_aprova_como_funcionario(): void
    {
        $novo = User::factory()->pendente()->create(['nome' => 'Rita Gomes', 'setor_id' => Setor::where('sigla', 'CAF')->value('id')]);

        Livewire::actingAs($this->tecnico)->test(Cadastros::class)
            ->assertDontSee('Como técnico')
            ->set('perfis.'.$novo->id, 'administrador')
            ->call('aprovar', $novo->id)
            ->assertSee('Só um administrador pode aprovar alguém como administrador.');

        $this->assertSame(SituacaoCadastro::Pendente, $novo->fresh()->situacao);
        $this->assertSame(Perfil::Funcionario, $novo->fresh()->perfil);
    }
}

<?php

namespace Tests\Feature;

use App\Enums\ImpedeTrabalho;
use App\Enums\Prioridade;
use App\Enums\StatusChamado;
use App\Enums\TipoMensagem;
use App\Models\Chamado;
use App\Models\Configuracao;
use App\Models\Mensagem;
use App\Models\PrazoSla;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BancoDeDadosTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_criam_os_dados_iniciais(): void
    {
        $this->assertSame(
            ['Computador', 'Impressora', 'Internet e rede', 'Sistemas', 'Acesso e senha', 'Outro'],
            TipoChamado::orderBy('ordem')->pluck('nome')->all(),
        );

        $urgente = PrazoSla::para(Prioridade::Urgente);
        $this->assertSame(30, $urgente->primeira_resposta_min);
        $this->assertSame(120, $urgente->solucao_min);
        $this->assertSame(1440, PrazoSla::para(Prioridade::Baixa)->solucao_min);

        $this->assertSame('09:00', Configuracao::valor('atendimento.horario')['inicio']);
        $this->assertSame('padrão', Configuracao::valor('nao.existe', 'padrão'));
    }

    public function test_numero_do_chamado_e_sequencial_no_ano(): void
    {
        $pessoa = User::factory()->create();
        $dados = [
            'assunto' => 'Impressora não imprime',
            'descricao' => 'Documentos parados na fila.',
            'tipo_chamado_id' => TipoChamado::where('nome', 'Impressora')->value('id'),
            'solicitante_id' => $pessoa->id,
            'aberto_por_id' => $pessoa->id,
        ];

        $primeiro = Chamado::criarNumerado($dados);
        $segundo = Chamado::criarNumerado($dados);

        $ano = now()->format('Y');
        $this->assertSame("$ano-0001", $primeiro->numero);
        $this->assertSame("$ano-0002", $segundo->numero);
        $this->assertSame(StatusChamado::Aberto, $primeiro->fresh()->status);
    }

    public function test_relacionamentos_do_chamado(): void
    {
        $setor = Setor::where('sigla', 'CAF')->firstOrFail();
        $pessoa = User::factory()->create(['nome' => 'Maria Souza', 'setor_id' => $setor->id]);
        $tecnico = User::factory()->tecnico()->create();
        $chamado = Chamado::factory()->create([
            'solicitante_id' => $pessoa->id,
            'setor_id' => $setor->id,
            'atendente_id' => $tecnico->id,
        ]);

        Mensagem::create(['chamado_id' => $chamado->id, 'autor_id' => $tecnico->id, 'tipo' => TipoMensagem::NotaInterna, 'corpo' => 'Verificar toner.']);
        Mensagem::create(['chamado_id' => $chamado->id, 'autor_id' => $tecnico->id, 'tipo' => TipoMensagem::Resposta, 'corpo' => 'Pode tentar de novo?']);

        $this->assertSame('MS', $chamado->solicitante->iniciais());
        $this->assertSame('CAF', $chamado->setor->sigla);
        $this->assertTrue($chamado->atendente->ehEquipeTi());
        $this->assertFalse($pessoa->ehEquipeTi());
        $this->assertCount(2, $chamado->mensagens);
        $this->assertCount(1, $chamado->mensagens()->visiveisAoFuncionario()->get());
        $this->assertCount(1, $tecnico->chamadosAtendidos);
    }

    public function test_prioridade_sugerida_pela_pergunta_do_portal(): void
    {
        $this->assertSame(Prioridade::Urgente, ImpedeTrabalho::Sim->prioridadeSugerida());
        $this->assertSame(Prioridade::Alta, ImpedeTrabalho::EmParte->prioridadeSugerida());
        $this->assertSame(Prioridade::Normal, ImpedeTrabalho::Nao->prioridadeSugerida());
    }

    public function test_unidades_oficiais_e_seeder_de_exemplo(): void
    {
        $this->assertSame(100, Setor::where('ativo', true)->count()); // 98 da planilha + CGL e CONTR-SAS
        $this->assertSame('COORD. DE GOVERNO LOCAL', Setor::firstWhere('sigla', 'CGL')->nome);
        $this->assertTrue(Setor::where('sigla', 'CONTR-SAS')->exists());
        $this->assertSame('COORD. DE ADMINISTRACAO E FINANCAS', Setor::where('sigla', 'CAF')->value('nome'));
        $this->assertTrue(Setor::where('sigla', 'EXP-CPDU')->exists());

        $this->seed();

        $this->assertSame(12, Chamado::count());
        $this->assertSame('NGTI', User::where('email', 'admin@exemplo.test')->first()->setor->sigla);
    }
}

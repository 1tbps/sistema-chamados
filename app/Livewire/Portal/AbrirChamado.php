<?php

namespace App\Livewire\Portal;

use App\Enums\AcaoEvento;
use App\Enums\ImpedeTrabalho;
use App\Enums\Origem;
use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\StatusChamado;
use App\Livewire\Painel\Configuracoes\TiposECampos;
use App\Models\Artigo;
use App\Models\CampoPersonalizado;
use App\Models\Chamado;
use App\Models\EventoChamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use App\Models\ValorCampo;
use App\Support\BuscaArtigos;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Formulário "Abrir novo chamado" do portal. Enquanto a pessoa digita o assunto,
 * sugere um artigo da base de conhecimento que pode resolver sem abrir chamado.
 */
class AbrirChamado extends Component
{
    use \App\Livewire\Concerns\RecebeAnexos;

    public ?int $tipoId = null;

    public string $assunto = '';

    public string $descricao = '';

    public ?int $setorId = null;

    public string $ramal = '';

    public ?string $impede = null;

    public string $equipamento = '';

    /** Respostas dos campos personalizados, por id do campo. */
    public array $valores = [];

    /** Artigos que a pessoa disse que não resolveram. */
    public array $dispensados = [];

    /** Número do chamado recém-aberto (mostra a confirmação). */
    public ?string $abertoNumero = null;

    /** A pessoa resolveu sozinha com a sugestão da base. */
    public bool $resolvidoPelaBase = false;

    /** Coordenador e administrador escolhem quem atende ('' = fica na fila). */
    public string $atendenteId = '';

    /** Funcionário: técnico de preferência ('' = qualquer técnico disponível). */
    public string $preferidoId = '';

    public function mount(): void
    {
        $user = Auth::user();
        $this->setorId = $user->setor_id;
        $this->ramal = (string) $user->ramal;
    }

    /** Coordenador e administrador podem escolher o técnico já na abertura. */
    #[Computed]
    public function podeAtribuir(): bool
    {
        return Gate::allows('coordenar');
    }

    #[Computed]
    public function tecnicos()
    {
        return User::whereIn('perfil', [Perfil::Tecnico, Perfil::Coordenador, Perfil::Administrador])
            ->where('situacao', SituacaoCadastro::Ativo)->orderBy('nome')->get();
    }

    /** Funcionário escolhe o técnico (quem já pode atribuir usa o campo da equipe). */
    #[Computed]
    public function podeEscolher(): bool
    {
        return ! $this->podeAtribuir && \App\Support\EscolhaDoTecnico::ligada() && $this->escolhiveis->isNotEmpty();
    }

    #[Computed]
    public function escolhiveis()
    {
        return User::escolhiveisNoPortal()->whereKeyNot(Auth::id())->orderBy('nome')->get();
    }

    public function escolherPreferido(string $id): void
    {
        $this->preferidoId = $id;
    }

    #[Computed]
    public function tipos()
    {
        return TipoChamado::where('ativo', true)->orderBy('ordem')->get();
    }

    #[Computed]
    public function setores()
    {
        return Setor::where('ativo', true)->orderBy('sigla')->get();
    }

    /** Campos personalizados do tipo escolhido (e os que valem para todos). */
    #[Computed]
    public function campos()
    {
        return CampoPersonalizado::paraTipo($this->tipoId)->get();
    }

    #[Computed]
    public function pedeRamal(): bool
    {
        return TiposECampos::opcionalLigado('formulario.ramal');
    }

    #[Computed]
    public function pedeAnexos(): bool
    {
        return TiposECampos::opcionalLigado('formulario.anexos');
    }

    #[Computed]
    public function pedeEquipamento(): bool
    {
        return TiposECampos::opcionalLigado('formulario.equipamento');
    }

    #[Computed]
    public function sugestao(): ?Artigo
    {
        if (mb_strlen(trim($this->assunto)) < 3) {
            return null;
        }

        return BuscaArtigos::sugerir($this->assunto, $this->tipoId, $this->dispensados)->first();
    }

    public function escolherTipo(int $id): void
    {
        $this->tipoId = $id;
    }

    public function escolherImpede(string $valor): void
    {
        $this->impede = ImpedeTrabalho::from($valor)->value;
    }

    public function resolveu(int $artigoId): void
    {
        Artigo::publicosPublicados()->whereKey($artigoId)->increment('resolveu_sem_chamado');
        $this->limpar();
        $this->resolvidoPelaBase = true;
    }

    public function naoResolveu(int $artigoId): void
    {
        $this->dispensados[] = $artigoId;
    }

    public function enviar(): void
    {
        $regras = [
            'tipoId' => ['required', Rule::exists('tipos_chamado', 'id')->where('ativo', true)],
            'assunto' => ['required', 'string', 'min:5', 'max:150'],
            'descricao' => ['required', 'string', 'min:10', 'max:5000'],
            'setorId' => ['required', Rule::exists('setores', 'id')->where('ativo', true)],
            'ramal' => ['nullable', 'string', 'max:20'],
            'equipamento' => ['nullable', 'string', 'max:150'],
            'impede' => ['required', Rule::enum(ImpedeTrabalho::class)],
        ];
        $nomes = ['atendenteId' => 'técnico'];
        if ($this->podeAtribuir) {
            $regras['atendenteId'] = ['nullable', Rule::exists('users', 'id')
                ->whereIn('perfil', [Perfil::Tecnico->value, Perfil::Coordenador->value, Perfil::Administrador->value])
                ->where('situacao', SituacaoCadastro::Ativo->value)];
        }
        $nomes['preferidoId'] = 'técnico';
        if ($this->podeEscolher) {
            // Só quem está na lista (forjar o formulário não adianta).
            $regras['preferidoId'] = ['nullable', Rule::in($this->escolhiveis->pluck('id')->map(fn ($id) => (string) $id)->all())];
        }
        foreach ($this->campos as $campo) {
            $regras["valores.{$campo->id}"] = $campo->regras();
            $nomes["valores.{$campo->id}"] = mb_strtolower($campo->rotulo);
        }
        $dados = $this->validate($regras, [], $nomes);
        if ($this->pedeAnexos) {
            $this->validarAnexos();
        }
        $dados['ramal'] = $this->pedeRamal ? ($dados['ramal'] ?? '') : '';
        $dados['equipamento'] = $this->pedeEquipamento ? trim($dados['equipamento'] ?? '') : '';
        $campos = $this->campos;

        $user = Auth::user();
        $impede = ImpedeTrabalho::from($dados['impede']);
        $atendente = $this->podeAtribuir && $this->atendenteId !== '' ? User::findOrFail((int) $this->atendenteId) : null;
        $escolhido = $this->podeEscolher && $this->preferidoId !== '' ? $this->escolhiveis->firstWhere('id', (int) $this->preferidoId) : null;

        $chamado = DB::transaction(function () use ($dados, $user, $impede, $campos, $atendente, $escolhido) {
            $chamado = Chamado::criarNumerado([
                'assunto' => trim($dados['assunto']),
                'descricao' => trim($dados['descricao']),
                'tipo_chamado_id' => $dados['tipoId'],
                'solicitante_id' => $user->id,
                'aberto_por_id' => $user->id,
                'setor_id' => $dados['setorId'],
                'ramal' => $dados['ramal'] ?: null,
                'equipamento' => $dados['equipamento'] ?: null,
                'ip_origem' => request()->ip(),
                'impede_trabalho' => $impede,
                'prioridade_sugerida' => $impede->prioridadeSugerida(),
                'prioridade' => $impede->prioridadeSugerida(),
                'status' => $atendente ? StatusChamado::EmAtendimento : StatusChamado::Aberto,
                // Escolhido pelo funcionário: já nasce com o técnico, mas como Aberto
                // (ele ainda não pegou); sem resposta no prazo, volta para a fila.
                'atendente_id' => ($atendente ?? $escolhido)?->id,
                'atribuido_em' => $atendente || $escolhido ? now() : null,
                'escolhido_pelo_solicitante' => (bool) $escolhido,
                'origem' => Origem::Portal,
            ]);

            EventoChamado::create([
                'chamado_id' => $chamado->id,
                'usuario_id' => $user->id,
                'acao' => AcaoEvento::Aberto,
            ]);
            if ($atendente?->id === $user->id) {
                EventoChamado::create(['chamado_id' => $chamado->id, 'usuario_id' => $user->id, 'acao' => AcaoEvento::Assumido, 'para' => (string) $user->id]);
            } elseif ($atendente) {
                EventoChamado::create(['chamado_id' => $chamado->id, 'usuario_id' => $user->id, 'acao' => AcaoEvento::Transferido, 'para' => $atendente->nome]);
            } elseif ($escolhido) {
                EventoChamado::create(['chamado_id' => $chamado->id, 'usuario_id' => $user->id, 'acao' => AcaoEvento::Escolhido, 'para' => $escolhido->nome, 'dados' => ['tecnico_id' => $escolhido->id]]);
            }

            foreach ($campos as $campo) {
                $valor = trim((string) ($this->valores[$campo->id] ?? ''));
                if ($valor !== '') {
                    ValorCampo::create(['chamado_id' => $chamado->id, 'campo_personalizado_id' => $campo->id, 'valor' => $valor]);
                }
            }

            // Guarda o ramal informado para já vir preenchido na próxima vez.
            if ($dados['ramal'] && $dados['ramal'] !== $user->ramal) {
                $user->update(['ramal' => $dados['ramal']]);
            }

            return $chamado;
        });

        if ($this->pedeAnexos && $this->arquivos) {
            \App\Support\Anexos::guardar($this->arquivos, $chamado, $user);
        }
        \App\Jobs\DescobrirNomeDaMaquina::dispatch($chamado->id);
        // Coordenador mandou para um técnico: só ele é avisado. Funcionário escolheu:
        // o escolhido recebe o aviso dele e a equipe o de chamado novo. Sem nada: a equipe.
        if ($escolhido) {
            \App\Support\Avisos::escolhido($chamado, $escolhido);
            \App\Support\Avisos::chamadoAberto($chamado, exceto: $escolhido);
        } elseif (! $atendente) {
            \App\Support\Avisos::chamadoAberto($chamado);
        } elseif ($atendente->id !== $user->id) {
            \App\Support\Avisos::atribuido($chamado, $atendente);
        }

        $this->limpar();
        $this->abertoNumero = $chamado->numero;
        $this->dispatch('chamado-aberto');
    }

    /** Volta ao formulário vazio depois da confirmação. */
    public function novo(): void
    {
        $this->abertoNumero = null;
        $this->resolvidoPelaBase = false;
    }

    private function limpar(): void
    {
        $this->reset(['tipoId', 'assunto', 'descricao', 'impede', 'equipamento', 'valores', 'arquivos', 'novos', 'dispensados', 'abertoNumero', 'resolvidoPelaBase', 'atendenteId', 'preferidoId']);
        $this->resetValidation();
        $this->mount();
    }

    public function render()
    {
        return view('livewire.portal.abrir-chamado');
    }
}

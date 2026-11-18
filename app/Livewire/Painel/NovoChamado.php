<?php

namespace App\Livewire\Painel;

use App\Enums\AcaoEvento;
use App\Enums\ImpedeTrabalho;
use App\Enums\Origem;
use App\Enums\Perfil;
use App\Enums\Prioridade;
use App\Enums\SituacaoCadastro;
use App\Enums\StatusChamado;
use App\Enums\TipoConta;
use App\Models\Chamado;
use App\Models\EventoChamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Models\User;
use App\Support\Avisos;
use App\Support\DominiosCorporativos;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Painel > Novo chamado: a TI abre um chamado em nome de alguém (ligação,
 * pedido no corredor). Se a pessoa ainda não tem conta, cadastra pelo e-mail;
 * quando ela entrar com o Google, a conta é ligada pelo mesmo e-mail.
 */
class NovoChamado extends Component
{
    public string $buscaPessoa = '';

    public ?int $solicitanteId = null;

    public bool $pessoaNova = false;

    public string $novoNome = '';

    public string $novoEmail = '';

    public ?int $tipoId = null;

    public string $assunto = '';

    public string $descricao = '';

    public ?int $setorId = null;

    public string $ramal = '';

    public string $impede = 'nao';

    public string $prioridade = 'normal';

    public bool $assumir = true;

    /** Coordenador e administrador escolhem quem atende ('' = fica na fila). */
    public string $atendenteId = '';

    public function mount(): void
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);
        $this->atendenteId = (string) Auth::id();
    }

    /** Coordenador e administrador podem atribuir o chamado a outro técnico já na abertura. */
    #[Computed]
    public function podeAtribuir(): bool
    {
        return in_array(Auth::user()->perfil, [Perfil::Coordenador, Perfil::Administrador], true);
    }

    #[Computed]
    public function tecnicos()
    {
        return User::whereIn('perfil', [Perfil::Tecnico, Perfil::Coordenador, Perfil::Administrador])
            ->where('situacao', SituacaoCadastro::Ativo)->orderBy('nome')->get();
    }

    #[Computed]
    public function encontrados()
    {
        $busca = trim($this->buscaPessoa);
        if (mb_strlen($busca) < 2 || $this->solicitanteId) {
            return collect();
        }

        return User::where('situacao', SituacaoCadastro::Ativo)
            ->where(fn ($q) => $q->where('nome', 'like', "%$busca%")->orWhere('email', 'like', "%$busca%"))
            ->with('setor')->orderBy('nome')->limit(8)->get();
    }

    #[Computed]
    public function solicitante(): ?User
    {
        return $this->solicitanteId ? User::with('setor')->find($this->solicitanteId) : null;
    }

    public function escolherPessoa(int $id): void
    {
        $pessoa = User::where('situacao', SituacaoCadastro::Ativo)->findOrFail($id);
        $this->solicitanteId = $pessoa->id;
        $this->pessoaNova = false;
        $this->setorId = $pessoa->setor_id;
        $this->ramal = (string) $pessoa->ramal;
    }

    public function trocarPessoa(): void
    {
        $this->reset('solicitanteId', 'buscaPessoa', 'pessoaNova', 'novoNome', 'novoEmail');
    }

    public function cadastrarPessoa(): void
    {
        $this->pessoaNova = true;
        $this->solicitanteId = null;
        $this->novoEmail = str_contains($this->buscaPessoa, '@') ? Str::lower(trim($this->buscaPessoa)) : '';
        $this->novoNome = str_contains($this->buscaPessoa, '@') ? '' : trim($this->buscaPessoa);
    }

    /** Ao escolher "impede o trabalho", sugere a prioridade (a TI pode mudar). */
    public function updatedImpede(string $valor): void
    {
        $this->prioridade = ImpedeTrabalho::from($valor)->prioridadeSugerida()->value;
    }

    public function salvar(): void
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);

        $this->validate([
            'solicitanteId' => [Rule::requiredIf(! $this->pessoaNova), 'nullable', Rule::exists('users', 'id')],
            'novoNome' => [Rule::requiredIf($this->pessoaNova), 'nullable', 'string', 'max:150'],
            'novoEmail' => [Rule::requiredIf($this->pessoaNova), 'nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'tipoId' => ['required', Rule::exists('tipos_chamado', 'id')->where('ativo', true)],
            'assunto' => ['required', 'string', 'min:5', 'max:150'],
            'descricao' => ['required', 'string', 'min:5', 'max:5000'],
            'setorId' => ['required', Rule::exists('setores', 'id')->where('ativo', true)],
            'ramal' => ['nullable', 'string', 'max:20'],
            'impede' => ['required', Rule::enum(ImpedeTrabalho::class)],
            'prioridade' => ['required', Rule::enum(Prioridade::class)],
            'atendenteId' => ['nullable', Rule::exists('users', 'id')
                ->whereIn('perfil', [Perfil::Tecnico->value, Perfil::Coordenador->value, Perfil::Administrador->value])
                ->where('situacao', SituacaoCadastro::Ativo->value)],
        ], [
            'solicitanteId.required' => 'Escolha para quem é o chamado.',
            'novoEmail.unique' => 'Já existe uma pessoa com esse e-mail: procure pelo nome.',
        ], ['novoNome' => 'nome', 'novoEmail' => 'e-mail', 'tipoId' => 'tipo de problema', 'setorId' => 'setor', 'impede' => '"Isso impede o trabalho?"', 'atendenteId' => 'técnico']);

        $tecnico = Auth::user();
        $impede = ImpedeTrabalho::from($this->impede);
        // Quem vai atender: técnico só escolhe entre ele mesmo e a fila;
        // coordenador e administrador escolhem qualquer pessoa da equipe.
        $atendente = $this->podeAtribuir
            ? ($this->atendenteId !== '' ? User::findOrFail((int) $this->atendenteId) : null)
            : ($this->assumir ? $tecnico : null);

        $chamado = DB::transaction(function () use ($tecnico, $impede, $atendente) {
            $solicitante = $this->pessoaNova
                ? User::create([
                    'nome' => trim($this->novoNome),
                    'email' => Str::lower(trim($this->novoEmail)),
                    'tipo_conta' => DominiosCorporativos::contem($this->novoEmail) ? TipoConta::Corporativa : TipoConta::Pessoal,
                    'perfil' => Perfil::Funcionario,
                    // Cadastrada pela TI: já está confirmada.
                    'situacao' => SituacaoCadastro::Ativo,
                    'aprovado_por_id' => $tecnico->id,
                    'aprovado_em' => now(),
                    'setor_id' => $this->setorId,
                    'ramal' => $this->ramal ?: null,
                ])
                : User::findOrFail($this->solicitanteId);

            $chamado = Chamado::criarNumerado([
                'assunto' => trim($this->assunto),
                'descricao' => trim($this->descricao),
                'tipo_chamado_id' => $this->tipoId,
                'solicitante_id' => $solicitante->id,
                'aberto_por_id' => $tecnico->id,
                'setor_id' => $this->setorId,
                'ramal' => $this->ramal ?: null,
                'impede_trabalho' => $impede,
                'prioridade_sugerida' => $impede->prioridadeSugerida(),
                'prioridade' => Prioridade::from($this->prioridade),
                'status' => $atendente ? StatusChamado::EmAtendimento : StatusChamado::Aberto,
                'atendente_id' => $atendente?->id,
                'atribuido_em' => $atendente ? now() : null,
                'origem' => Origem::Painel,
            ]);

            EventoChamado::create(['chamado_id' => $chamado->id, 'usuario_id' => $tecnico->id, 'acao' => AcaoEvento::Aberto,
                'dados' => ['em_nome_de' => $solicitante->nome]]);
            if ($atendente?->id === $tecnico->id) {
                EventoChamado::create(['chamado_id' => $chamado->id, 'usuario_id' => $tecnico->id, 'acao' => AcaoEvento::Assumido, 'para' => (string) $tecnico->id]);
            } elseif ($atendente) {
                EventoChamado::create(['chamado_id' => $chamado->id, 'usuario_id' => $tecnico->id, 'acao' => AcaoEvento::Transferido, 'para' => $atendente->nome]);
            }

            return $chamado;
        });

        Avisos::chamadoAbertoPelaTi($chamado);
        if (! $atendente) {
            Avisos::chamadoAberto($chamado);
        } elseif ($atendente->id !== $tecnico->id) {
            Avisos::atribuido($chamado, $atendente);
        }

        $this->redirectRoute('painel.chamado', $chamado);
    }

    public function render()
    {
        return view('livewire.painel.novo-chamado', [
            'tipos' => TipoChamado::where('ativo', true)->orderBy('ordem')->get(),
            'setores' => Setor::where('ativo', true)->orderBy('sigla')->get(),
        ]);
    }
}

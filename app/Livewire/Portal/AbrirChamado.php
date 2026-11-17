<?php

namespace App\Livewire\Portal;

use App\Enums\AcaoEvento;
use App\Enums\ImpedeTrabalho;
use App\Enums\Origem;
use App\Enums\StatusChamado;
use App\Models\Artigo;
use App\Models\Chamado;
use App\Models\EventoChamado;
use App\Models\Setor;
use App\Models\TipoChamado;
use App\Support\BuscaArtigos;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

/**
 * Formulário "Abrir novo chamado" do portal. Enquanto a pessoa digita o assunto,
 * sugere um artigo da base de conhecimento que pode resolver sem abrir chamado.
 */
class AbrirChamado extends Component
{
    public ?int $tipoId = null;

    public string $assunto = '';

    public string $descricao = '';

    public ?int $setorId = null;

    public string $ramal = '';

    public ?string $impede = null;

    /** Artigos que a pessoa disse que não resolveram. */
    public array $dispensados = [];

    /** Número do chamado recém-aberto (mostra a confirmação). */
    public ?string $abertoNumero = null;

    /** A pessoa resolveu sozinha com a sugestão da base. */
    public bool $resolvidoPelaBase = false;

    public function mount(): void
    {
        $user = Auth::user();
        $this->setorId = $user->setor_id;
        $this->ramal = (string) $user->ramal;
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
        $dados = $this->validate([
            'tipoId' => ['required', Rule::exists('tipos_chamado', 'id')->where('ativo', true)],
            'assunto' => ['required', 'string', 'min:5', 'max:150'],
            'descricao' => ['required', 'string', 'min:10', 'max:5000'],
            'setorId' => ['required', Rule::exists('setores', 'id')->where('ativo', true)],
            'ramal' => ['nullable', 'string', 'max:20'],
            'impede' => ['required', Rule::enum(ImpedeTrabalho::class)],
        ]);

        $user = Auth::user();
        $impede = ImpedeTrabalho::from($dados['impede']);

        $chamado = DB::transaction(function () use ($dados, $user, $impede) {
            $chamado = Chamado::criarNumerado([
                'assunto' => trim($dados['assunto']),
                'descricao' => trim($dados['descricao']),
                'tipo_chamado_id' => $dados['tipoId'],
                'solicitante_id' => $user->id,
                'aberto_por_id' => $user->id,
                'setor_id' => $dados['setorId'],
                'ramal' => $dados['ramal'] ?: null,
                'impede_trabalho' => $impede,
                'prioridade_sugerida' => $impede->prioridadeSugerida(),
                'prioridade' => $impede->prioridadeSugerida(),
                'status' => StatusChamado::Aberto,
                'origem' => Origem::Portal,
            ]);

            EventoChamado::create([
                'chamado_id' => $chamado->id,
                'usuario_id' => $user->id,
                'acao' => AcaoEvento::Aberto,
            ]);

            // Guarda o ramal informado para já vir preenchido na próxima vez.
            if ($dados['ramal'] && $dados['ramal'] !== $user->ramal) {
                $user->update(['ramal' => $dados['ramal']]);
            }

            return $chamado;
        });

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
        $this->reset(['tipoId', 'assunto', 'descricao', 'impede', 'dispensados', 'abertoNumero', 'resolvidoPelaBase']);
        $this->resetValidation();
        $this->mount();
    }

    public function render()
    {
        return view('livewire.portal.abrir-chamado');
    }
}

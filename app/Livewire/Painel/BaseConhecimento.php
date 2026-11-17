<?php

namespace App\Livewire\Painel;

use App\Enums\SituacaoArtigo;
use App\Enums\VisibilidadeArtigo;
use App\Models\Artigo;
use App\Models\Chamado;
use App\Models\TipoChamado;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Painel > Base de conhecimento: lista de artigos e editor. Técnico salva
 * rascunho ou envia para aprovação; coordenador ou administrador publica.
 * Ver design/telas (09-base-de-conhecimento.png).
 */
class BaseConhecimento extends Component
{
    public const ABAS = [
        'todos' => 'Todos',
        'publico' => 'Público',
        'interno' => 'Interno TI',
        'aprovacao' => 'Para aprovar',
        'rascunhos' => 'Rascunhos',
        'arquivados' => 'Arquivados',
    ];

    #[Url(except: 'todos')]
    public string $aba = 'todos';

    #[Url(except: '')]
    public string $busca = '';

    /** null = editor fechado; 0 = novo; id = editando. */
    #[Url(as: 'artigo', except: null)]
    public ?int $editando = null;

    public string $titulo = '';

    public ?int $tipoId = null;

    public string $visibilidade = 'publico';

    public string $palavrasChave = '';

    public string $conteudo = '';

    public ?int $chamadoOrigemId = null;

    public ?string $aviso = null;

    public function mount(): void
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);

        // "Salvar esta solução na base", vindo da tela do chamado.
        if ($numero = request()->query('do_chamado')) {
            $chamado = Chamado::where('numero', $numero)->whereNotNull('solucao')->first();
            if ($chamado) {
                $this->novo();
                $this->titulo = Str::limit($chamado->assunto, 200, '');
                $this->tipoId = $chamado->tipo_chamado_id;
                $this->visibilidade = 'interno';
                $this->conteudo = $chamado->solucao;
                $this->chamadoOrigemId = $chamado->id;
            }
        } elseif ($this->editando) {
            $this->editar($this->editando);
        }
    }

    public function novo(): void
    {
        $this->resetValidation();
        $this->reset('titulo', 'tipoId', 'visibilidade', 'palavrasChave', 'conteudo', 'chamadoOrigemId', 'aviso');
        $this->editando = 0;
    }

    public function editar(int $id): void
    {
        $a = Artigo::find($id);
        if (! $a) {
            $this->editando = null;

            return;
        }
        $this->resetValidation();
        $this->aviso = null;
        $this->editando = $a->id;
        $this->titulo = $a->titulo;
        $this->tipoId = $a->tipo_chamado_id;
        $this->visibilidade = $a->visibilidade->value;
        $this->palavrasChave = (string) $a->palavras_chave;
        $this->conteudo = $a->conteudo;
        $this->chamadoOrigemId = $a->chamado_origem_id;
    }

    public function fechar(): void
    {
        $this->editando = null;
    }

    /** "rascunho" ou "publicar" (que vira "aguardando aprovação" para técnico). */
    public function salvar(string $acao = 'rascunho'): void
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);
        $this->validate([
            'titulo' => ['required', 'string', 'min:5', 'max:200'],
            'tipoId' => ['nullable', Rule::exists('tipos_chamado', 'id')],
            'visibilidade' => ['required', Rule::enum(VisibilidadeArtigo::class)],
            'palavrasChave' => ['nullable', 'string', 'max:255'],
            'conteudo' => ['required', 'string', 'min:10', 'max:20000'],
        ], [], ['titulo' => 'título', 'tipoId' => 'categoria', 'palavrasChave' => 'palavras-chave', 'conteudo' => 'passo a passo']);

        $podePublicar = Gate::allows('coordenar');
        $artigo = $this->editando ? Artigo::findOrFail($this->editando) : new Artigo(['autor_id' => Auth::id(), 'chamado_origem_id' => $this->chamadoOrigemId]);

        $artigo->fill([
            'titulo' => trim($this->titulo),
            'tipo_chamado_id' => $this->tipoId,
            'visibilidade' => $this->visibilidade,
            'palavras_chave' => self::normalizarPalavras($this->palavrasChave),
            'conteudo' => trim($this->conteudo),
        ]);
        if (! $artigo->slug) {
            $artigo->slug = self::slugUnico($this->titulo);
        }

        if ($acao === 'publicar') {
            if ($podePublicar) {
                $artigo->situacao = SituacaoArtigo::Publicado;
                $artigo->aprovado_por_id = Auth::id();
                $artigo->publicado_em ??= now();
                $this->aviso = 'Artigo publicado.';
            } else {
                $artigo->situacao = SituacaoArtigo::AguardandoAprovacao;
                $this->aviso = 'Enviado para aprovação de um coordenador.';
            }
        } else {
            // Editar um publicado como "rascunho" o tira do ar.
            $artigo->situacao = SituacaoArtigo::Rascunho;
            $this->aviso = 'Rascunho salvo.';
        }

        $artigo->save();
        $this->editando = $artigo->id;
    }

    public function arquivar(int $id): void
    {
        Gate::authorize('coordenar');
        Artigo::findOrFail($id)->update(['situacao' => SituacaoArtigo::Arquivado]);
        $this->aviso = 'Artigo arquivado: não aparece mais no portal nem nas sugestões.';
    }

    public static function normalizarPalavras(string $texto): ?string
    {
        $lista = collect(preg_split('/[,;\n]+/', mb_strtolower($texto)))->map(fn ($p) => trim($p))->filter()->unique()->take(20);

        return $lista->isEmpty() ? null : mb_substr($lista->implode(', '), 0, 255);
    }

    private static function slugUnico(string $titulo): string
    {
        $base = Str::slug(Str::limit($titulo, 180, '')) ?: 'artigo';
        $slug = $base;
        for ($i = 2; Artigo::where('slug', $slug)->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    public function render()
    {
        $busca = trim($this->busca);
        $artigos = Artigo::query()
            ->with(['tipoChamado', 'autor'])
            ->when($this->aba === 'publico', fn ($q) => $q->where('situacao', SituacaoArtigo::Publicado)->where('visibilidade', VisibilidadeArtigo::Publico))
            ->when($this->aba === 'interno', fn ($q) => $q->where('situacao', SituacaoArtigo::Publicado)->where('visibilidade', VisibilidadeArtigo::Interno))
            ->when($this->aba === 'aprovacao', fn ($q) => $q->where('situacao', SituacaoArtigo::AguardandoAprovacao))
            ->when($this->aba === 'rascunhos', fn ($q) => $q->where('situacao', SituacaoArtigo::Rascunho))
            ->when($this->aba === 'arquivados', fn ($q) => $q->where('situacao', SituacaoArtigo::Arquivado))
            ->when($this->aba === 'todos', fn ($q) => $q->where('situacao', '!=', SituacaoArtigo::Arquivado))
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q->where('titulo', 'like', "%$busca%")
                ->orWhere('palavras_chave', 'like', "%$busca%")->orWhere('conteudo', 'like', "%$busca%")))
            ->orderByRaw("CASE situacao WHEN 'aguardando_aprovacao' THEN 0 ELSE 1 END")
            ->latest('updated_at')->get();

        return view('livewire.painel.base-conhecimento', [
            'artigos' => $artigos,
            'tipos' => TipoChamado::where('ativo', true)->orderBy('ordem')->get(),
            'pendentes' => Artigo::where('situacao', SituacaoArtigo::AguardandoAprovacao)->count(),
            'atual' => $this->editando ? Artigo::with(['aprovadoPor', 'chamadoOrigem'])->find($this->editando) : null,
        ]);
    }
}

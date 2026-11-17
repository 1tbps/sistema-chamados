<?php

namespace App\Livewire\Painel\Configuracoes;

use App\Enums\TipoCampo;
use App\Models\CampoPersonalizado;
use App\Models\Configuracao;
use App\Models\TipoChamado;
use App\Models\ValorCampo;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;

/**
 * Configurações > Tipos e campos: tipos de chamado, campos fixos do formulário
 * que podem ser ligados/desligados e campos personalizados.
 */
class TiposECampos extends Component
{
    /** Campos fixos que o administrador pode ligar ou desligar. */
    public const OPCIONAIS = [
        'formulario.ramal' => ['Ramal para contato', 'Texto curto'],
        'formulario.equipamento' => ['Nº de patrimônio ou equipamento', 'Opcional, ajuda a achar a máquina'],
        'formulario.anexos' => ['Anexos', 'Prints e PDFs até 10 MB'],
    ];

    // Tipo de chamado em edição (null = fechado, 0 = novo)
    public ?int $tipoEditando = null;

    public string $tipoNome = '';

    public string $tipoDescricao = '';

    public int $tipoOrdem = 0;

    // Campo personalizado em edição
    public ?int $campoEditando = null;

    public string $campoRotulo = '';

    public ?int $campoTipoChamado = null;

    public string $campoTipo = 'texto';

    public string $campoOpcoes = '';

    public string $campoAjuda = '';

    public bool $campoObrigatorio = false;

    public int $campoOrdem = 0;

    public function mount(): void
    {
        Gate::authorize('administrar');
    }

    public static function opcionalLigado(string $chave): bool
    {
        return (bool) Configuracao::valor($chave, true);
    }

    public function alternarOpcional(string $chave): void
    {
        Gate::authorize('administrar');
        abort_unless(array_key_exists($chave, self::OPCIONAIS), 404);
        Configuracao::definir($chave, ! self::opcionalLigado($chave));
    }

    // ---- Tipos de chamado ----

    public function novoTipo(): void
    {
        $this->resetValidation();
        $this->reset('tipoNome', 'tipoDescricao');
        $this->tipoOrdem = (int) TipoChamado::max('ordem') + 1;
        $this->tipoEditando = 0;
    }

    public function editarTipo(int $id): void
    {
        $tipo = TipoChamado::findOrFail($id);
        $this->resetValidation();
        $this->tipoEditando = $tipo->id;
        $this->tipoNome = $tipo->nome;
        $this->tipoDescricao = (string) $tipo->descricao;
        $this->tipoOrdem = $tipo->ordem;
    }

    public function salvarTipo(): void
    {
        Gate::authorize('administrar');
        $dados = $this->validate([
            'tipoNome' => ['required', 'string', 'max:80', Rule::unique('tipos_chamado', 'nome')->ignore($this->tipoEditando ?: null)],
            'tipoDescricao' => ['nullable', 'string', 'max:255'],
            'tipoOrdem' => ['integer', 'min:0', 'max:999'],
        ], [], ['tipoNome' => 'nome', 'tipoDescricao' => 'descrição', 'tipoOrdem' => 'ordem']);

        $campos = ['nome' => trim($dados['tipoNome']), 'descricao' => trim($dados['tipoDescricao']) ?: null, 'ordem' => $dados['tipoOrdem']];
        $this->tipoEditando
            ? TipoChamado::findOrFail($this->tipoEditando)->update($campos)
            : TipoChamado::create([...$campos, 'ativo' => true]);

        $this->tipoEditando = null;
    }

    public function alternarTipo(int $id): void
    {
        Gate::authorize('administrar');
        $tipo = TipoChamado::findOrFail($id);
        $tipo->update(['ativo' => ! $tipo->ativo]);
    }

    // ---- Campos personalizados ----

    public function novoCampo(): void
    {
        $this->resetValidation();
        $this->reset('campoRotulo', 'campoTipoChamado', 'campoTipo', 'campoOpcoes', 'campoAjuda', 'campoObrigatorio');
        $this->campoOrdem = (int) CampoPersonalizado::max('ordem') + 1;
        $this->campoEditando = 0;
    }

    public function editarCampo(int $id): void
    {
        $campo = CampoPersonalizado::findOrFail($id);
        $this->resetValidation();
        $this->campoEditando = $campo->id;
        $this->campoRotulo = $campo->rotulo;
        $this->campoTipoChamado = $campo->tipo_chamado_id;
        $this->campoTipo = $campo->tipo->value;
        $this->campoOpcoes = implode("\n", $campo->opcoes ?? []);
        $this->campoAjuda = (string) $campo->ajuda;
        $this->campoObrigatorio = $campo->obrigatorio;
        $this->campoOrdem = $campo->ordem;
    }

    public function salvarCampo(): void
    {
        Gate::authorize('administrar');
        $this->validate([
            'campoRotulo' => ['required', 'string', 'max:100'],
            'campoTipoChamado' => ['nullable', Rule::exists('tipos_chamado', 'id')],
            'campoTipo' => ['required', Rule::enum(TipoCampo::class)],
            'campoOpcoes' => [Rule::requiredIf($this->campoTipo === TipoCampo::Lista->value), 'nullable', 'string', 'max:2000'],
            'campoAjuda' => ['nullable', 'string', 'max:255'],
            'campoOrdem' => ['integer', 'min:0', 'max:999'],
        ], [], ['campoRotulo' => 'nome do campo', 'campoTipo' => 'tipo do campo', 'campoOpcoes' => 'opções', 'campoAjuda' => 'texto de ajuda']);

        $opcoes = $this->campoTipo === TipoCampo::Lista->value
            ? collect(preg_split('/\R/', $this->campoOpcoes))->map(fn ($o) => trim($o))->filter()->unique()->values()->all()
            : null;

        // Nome interno único por tipo: "patrimonio", "patrimonio_2"...
        $base = Str::slug($this->campoRotulo, '_') ?: 'campo';
        $chave = $base;
        for ($i = 2; CampoPersonalizado::where('tipo_chamado_id', $this->campoTipoChamado)->where('chave', $chave)
            ->when($this->campoEditando, fn ($q) => $q->whereKeyNot($this->campoEditando))->exists(); $i++) {
            $chave = $base.'_'.$i;
        }

        $campos = [
            'rotulo' => trim($this->campoRotulo),
            'tipo_chamado_id' => $this->campoTipoChamado,
            'tipo' => $this->campoTipo,
            'opcoes' => $opcoes,
            'ajuda' => trim($this->campoAjuda) ?: null,
            'obrigatorio' => $this->campoObrigatorio,
            'ordem' => $this->campoOrdem,
        ];

        if ($this->campoEditando) {
            $campo = CampoPersonalizado::findOrFail($this->campoEditando);
            // A chave só muda se o campo ainda não tem respostas guardadas.
            $temValores = ValorCampo::where('campo_personalizado_id', $campo->id)->exists();
            $campo->update($temValores ? $campos : [...$campos, 'chave' => $chave]);
        } else {
            CampoPersonalizado::create([...$campos, 'chave' => $chave, 'ativo' => true]);
        }

        $this->campoEditando = null;
    }

    public function alternarCampo(int $id): void
    {
        Gate::authorize('administrar');
        $campo = CampoPersonalizado::findOrFail($id);
        $campo->update(['ativo' => ! $campo->ativo]);
    }

    /** Excluir só é possível enquanto nenhum chamado usou o campo; depois, desative. */
    public function excluirCampo(int $id): void
    {
        Gate::authorize('administrar');
        $campo = CampoPersonalizado::findOrFail($id);
        if (! ValorCampo::where('campo_personalizado_id', $campo->id)->exists()) {
            $campo->delete();
        }
    }

    public function render()
    {
        return view('livewire.painel.configuracoes.tipos-e-campos', [
            'tipos' => TipoChamado::withCount('chamados')->orderByDesc('ativo')->orderBy('ordem')->get(),
            'campos' => CampoPersonalizado::with('tipoChamado')->withCount(['valores'])->orderByDesc('ativo')->orderBy('ordem')->get(),
        ]);
    }
}

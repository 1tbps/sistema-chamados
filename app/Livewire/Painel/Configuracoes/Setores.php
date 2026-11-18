<?php

namespace App\Livewire\Painel\Configuracoes;

use App\Models\Chamado;
use App\Models\Setor;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Configurações > Setores: as unidades administrativas que as pessoas escolhem.
 * Setor em uso (por pessoas ou chamados) não é excluído, só desativado: some das
 * listas de escolha, mas o histórico continua.
 */
class Setores extends Component
{
    #[Url(except: '')]
    public string $busca = '';

    #[Url(except: 'ativos')]
    public string $filtro = 'ativos';

    /** Setor em edição: null = formulário fechado, 0 = novo. */
    public ?int $editando = null;

    public string $sigla = '';

    public string $nome = '';

    public string $codigo = '';

    public string $andar = '';

    public ?string $aviso = null;

    public bool $avisoErro = false;

    public function mount(): void
    {
        Gate::authorize('administrar');
    }

    private function avisar(string $texto, bool $erro = false): void
    {
        $this->aviso = $texto;
        $this->avisoErro = $erro;
    }

    public function novo(): void
    {
        $this->resetValidation();
        $this->reset('sigla', 'nome', 'codigo', 'andar', 'aviso');
        $this->editando = 0;
    }

    public function editar(int $id): void
    {
        $setor = Setor::findOrFail($id);
        $this->resetValidation();
        $this->aviso = null;
        $this->editando = $setor->id;
        $this->sigla = $setor->sigla;
        $this->nome = $setor->nome;
        $this->codigo = (string) $setor->codigo;
        $this->andar = (string) $setor->andar;
    }

    public function cancelar(): void
    {
        $this->resetValidation();
        $this->reset('editando', 'sigla', 'nome', 'codigo', 'andar');
    }

    public function salvar(): void
    {
        Gate::authorize('administrar');
        $id = $this->editando ?: null;
        // Mesmo padrão da lista oficial: sigla e nome em maiúsculas.
        $this->sigla = Str::upper(trim($this->sigla));
        $this->nome = Str::upper(trim($this->nome));
        $this->codigo = trim($this->codigo);
        $this->andar = trim($this->andar);

        $this->validate([
            'sigla' => ['required', 'max:20', 'regex:/^[A-Z0-9][A-Z0-9-]*$/', Rule::unique('setores', 'sigla')->ignore($id)],
            'nome' => ['required', 'string', 'max:120'],
            'codigo' => ['nullable', 'integer', 'min:1', 'max:65535', Rule::unique('setores', 'codigo')->ignore($id)],
            'andar' => ['nullable', 'string', 'max:40'],
        ], [
            'sigla.regex' => 'Use só letras, números e hífen, sem espaços (ex.: CONTR-SAS).',
            'sigla.unique' => 'Já existe um setor com esta sigla.',
            'codigo.unique' => 'Já existe um setor com este código.',
        ], ['sigla' => 'sigla', 'nome' => 'nome', 'codigo' => 'código', 'andar' => 'andar']);

        $dados = [
            'sigla' => $this->sigla,
            'nome' => $this->nome,
            'codigo' => $this->codigo === '' ? null : (int) $this->codigo,
            'andar' => $this->andar ?: null,
        ];
        if ($id) {
            Setor::findOrFail($id)->update($dados);
        } else {
            Setor::create($dados + ['ativo' => true]);
        }

        $this->cancelar();
        $this->avisar($id ? "Setor {$dados['sigla']} salvo." : "Setor {$dados['sigla']} cadastrado.");
    }

    public function alternarAtivo(int $id): void
    {
        Gate::authorize('administrar');
        $setor = Setor::findOrFail($id);
        $setor->update(['ativo' => ! $setor->ativo]);
        $this->avisar($setor->ativo
            ? "Setor {$setor->sigla} reativado."
            : "Setor {$setor->sigla} desativado: não aparece mais para escolher. Quem já está nele continua, e o histórico fica.");
    }

    public function excluir(int $id): void
    {
        Gate::authorize('administrar');
        $setor = Setor::findOrFail($id);
        if (User::where('setor_id', $id)->exists() || Chamado::where('setor_id', $id)->exists()) {
            $this->avisar("O setor {$setor->sigla} tem pessoas ou chamados. Desative em vez de excluir.", true);

            return;
        }
        $setor->delete();
        if ($this->editando === $id) {
            $this->cancelar();
        }
        $this->avisar("Setor {$setor->sigla} excluído.");
    }

    public function render()
    {
        $busca = trim($this->busca);
        $setores = Setor::query()
            ->withCount(['pessoas', 'chamados'])
            ->when($this->filtro === 'ativos', fn ($q) => $q->where('ativo', true))
            ->when($this->filtro === 'inativos', fn ($q) => $q->where('ativo', false))
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q->where('sigla', 'like', "%$busca%")->orWhere('nome', 'like', "%$busca%")))
            ->orderBy('sigla')
            ->get();

        return view('livewire.painel.configuracoes.setores', [
            'setores' => $setores,
            'totalAtivos' => Setor::where('ativo', true)->count(),
        ]);
    }
}

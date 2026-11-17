<?php

namespace App\Livewire\Painel;

use App\Models\RespostaPronta;
use App\Models\TipoChamado;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Cadastro das respostas prontas usadas na tela de atendimento. */
class RespostasProntas extends Component
{
    /** null = fechado; 0 = nova; id = editando. */
    public ?int $editando = null;

    public string $titulo = '';

    public string $corpo = '';

    public ?int $tipoId = null;

    public int $ordem = 0;

    public function mount(): void
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);
    }

    public function nova(): void
    {
        $this->resetValidation();
        $this->reset('titulo', 'corpo', 'tipoId', 'ordem');
        $this->editando = 0;
    }

    public function editar(int $id): void
    {
        $r = RespostaPronta::findOrFail($id);
        $this->resetValidation();
        $this->editando = $r->id;
        $this->titulo = $r->titulo;
        $this->corpo = $r->corpo;
        $this->tipoId = $r->tipo_chamado_id;
        $this->ordem = $r->ordem;
    }

    public function cancelar(): void
    {
        $this->editando = null;
    }

    public function salvar(): void
    {
        $dados = $this->validate([
            'titulo' => ['required', 'string', 'max:100'],
            'corpo' => ['required', 'string', 'max:5000'],
            'tipoId' => ['nullable', Rule::exists('tipos_chamado', 'id')],
            'ordem' => ['integer', 'min:0', 'max:999'],
        ], [], ['titulo' => 'título', 'corpo' => 'texto', 'tipoId' => 'tipo', 'ordem' => 'ordem']);

        $campos = [
            'titulo' => trim($dados['titulo']),
            'corpo' => trim($dados['corpo']),
            'tipo_chamado_id' => $dados['tipoId'],
            'ordem' => $dados['ordem'],
        ];

        if ($this->editando) {
            RespostaPronta::findOrFail($this->editando)->update($campos);
        } else {
            RespostaPronta::create([...$campos, 'criado_por_id' => Auth::id(), 'ativo' => true]);
        }

        $this->editando = null;
    }

    public function alternarAtivo(int $id): void
    {
        $r = RespostaPronta::findOrFail($id);
        $r->update(['ativo' => ! $r->ativo]);
    }

    public function excluir(int $id): void
    {
        RespostaPronta::findOrFail($id)->delete();
        if ($this->editando === $id) {
            $this->editando = null;
        }
    }

    public function render()
    {
        return view('livewire.painel.respostas-prontas', [
            'respostas' => RespostaPronta::with(['tipoChamado', 'criadoPor'])->orderByDesc('ativo')->orderBy('ordem')->orderBy('titulo')->get(),
            'tipos' => TipoChamado::where('ativo', true)->orderBy('ordem')->get(),
        ]);
    }
}

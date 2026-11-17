<?php

namespace App\Livewire\Painel\Configuracoes;

use App\Enums\Prioridade;
use App\Models\Configuracao;
use App\Models\Feriado;
use App\Models\PrazoSla;
use App\Support\Sla;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Component;

/** Configurações > Prazos (SLA): prazos por prioridade, horário de atendimento e feriados. */
class Prazos extends Component
{
    /** @var array<string, array{resposta: int, solucao: int}> minutos por prioridade */
    public array $prazos = [];

    public array $dias = [];

    public string $inicio = '09:00';

    public string $fim = '17:00';

    public string $feriadoData = '';

    public string $feriadoDescricao = '';

    public bool $salvo = false;

    public function mount(): void
    {
        Gate::authorize('administrar');
        foreach (PrazoSla::all() as $p) {
            $this->prazos[$p->prioridade->value] = ['resposta' => $p->primeira_resposta_min, 'solucao' => $p->solucao_min];
        }
        $h = Sla::horario();
        $this->dias = array_map('strval', $h['dias']);
        $this->inicio = $h['inicio'];
        $this->fim = $h['fim'];
    }

    public function updated(): void
    {
        $this->salvo = false;
    }

    public function salvar(): void
    {
        Gate::authorize('administrar');
        $regras = [
            'dias' => ['required', 'array', 'min:1'],
            'dias.*' => [Rule::in(['1', '2', '3', '4', '5', '6', '7'])],
            'inicio' => ['required', 'date_format:H:i'],
            'fim' => ['required', 'date_format:H:i', 'after:inicio'],
        ];
        foreach (Prioridade::cases() as $p) {
            $regras["prazos.{$p->value}.resposta"] = ['required', 'integer', 'min:5', 'max:100000'];
            $regras["prazos.{$p->value}.solucao"] = ['required', 'integer', 'min:5', 'max:100000', "gte:prazos.{$p->value}.resposta"];
        }
        $this->validate($regras, [
            'fim.after' => 'O fim do expediente precisa ser depois do início.',
            'dias.required' => 'Escolha pelo menos um dia de atendimento.',
            'prazos.*.solucao.gte' => 'A solução não pode ter prazo menor que a primeira resposta.',
        ], ['inicio' => 'início', 'fim' => 'fim']);

        foreach (Prioridade::cases() as $p) {
            PrazoSla::updateOrCreate(['prioridade' => $p->value], [
                'primeira_resposta_min' => (int) $this->prazos[$p->value]['resposta'],
                'solucao_min' => (int) $this->prazos[$p->value]['solucao'],
            ]);
        }
        $dias = array_map('intval', $this->dias);
        sort($dias);
        Configuracao::definir('atendimento.horario', ['dias' => $dias, 'inicio' => $this->inicio, 'fim' => $this->fim]);
        Sla::esquecer();
        $this->salvo = true;
    }

    public function adicionarFeriado(): void
    {
        Gate::authorize('administrar');
        $this->validate([
            'feriadoData' => ['required', 'date', function ($atributo, $valor, $falhar) {
                if (Feriado::whereDate('data', $valor)->exists()) {
                    $falhar('Essa data já está cadastrada.');
                }
            }],
            'feriadoDescricao' => ['required', 'string', 'max:100'],
        ], [], ['feriadoData' => 'data', 'feriadoDescricao' => 'descrição']);

        Feriado::create(['data' => $this->feriadoData, 'descricao' => trim($this->feriadoDescricao)]);
        Sla::esquecer();
        $this->reset('feriadoData', 'feriadoDescricao');
    }

    public function removerFeriado(int $id): void
    {
        Gate::authorize('administrar');
        Feriado::whereKey($id)->delete();
        Sla::esquecer();
    }

    public function render()
    {
        return view('livewire.painel.configuracoes.prazos', [
            'feriados' => Feriado::where('data', '>=', now()->startOfYear())->orderBy('data')->get(),
        ]);
    }
}

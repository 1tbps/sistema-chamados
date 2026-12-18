<?php

namespace App\Livewire\Painel;

use App\Enums\AcaoEvento;
use App\Enums\Prioridade;
use App\Enums\StatusChamado;
use App\Models\Chamado;
use App\Models\EventoChamado;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

/**
 * Fila de chamados da TI: todos os chamados em aberto, com abas, busca,
 * ordenação e o botão "Assumir".
 */
class Fila extends Component
{
    use WithPagination;

    public const ABAS = [
        'todos' => 'Todos',
        'sem_atendente' => 'Sem atendente',
        'meus' => 'Meus',
        'estourados' => 'Prazo estourado',
    ];

    public const ORDENS = [
        'prazo' => 'Prazo',
        'prioridade' => 'Prioridade',
        'recentes' => 'Mais recentes',
        'antigos' => 'Mais antigos',
    ];

    /** Situação do chamado: a fila normal mostra só os em aberto. */
    public const SITUACOES = [
        'abertos' => 'Em aberto',
        'encerrados' => 'Resolvidos e fechados',
        'todos' => 'Todos',
    ];

    #[Url(except: 'todos')]
    public string $aba = 'todos';

    #[Url(except: 'abertos')]
    public string $situacao = 'abertos';

    #[Url(except: '')]
    public string $busca = '';

    #[Url(except: 'prazo')]
    public string $ordem = 'prazo';

    /** Tela "Meus atendimentos": só os chamados em que a pessoa é a atendente. */
    #[Locked]
    public bool $soMeus = false;

    /** Aviso depois de clicar em Assumir. */
    public ?string $aviso = null;

    public bool $avisoErro = false;

    public function mount(bool $soMeus = false): void
    {
        $this->soMeus = $soMeus;
        if ($soMeus) {
            // Os atendimentos da pessoa costumam estar já resolvidos: mostra todos.
            if (! request()->has('situacao')) {
                $this->situacao = 'todos';
            }
            if (! array_key_exists($this->aba, $this->abas())) {
                $this->aba = 'todos';
            }
        }
    }

    /** Abas da tela: em "Meus atendimentos" não há "Todos" nem "Sem atendente". */
    public function abas(): array
    {
        return $this->soMeus ? ['todos' => 'Meus', 'estourados' => 'Prazo estourado'] : self::ABAS;
    }

    public function updated($propriedade): void
    {
        if (! array_key_exists($this->aba, $this->abas())) {
            $this->aba = 'todos';
        }
        if (! array_key_exists($this->ordem, self::ORDENS)) {
            $this->ordem = 'prazo';
        }
        if (! array_key_exists($this->situacao, self::SITUACOES)) {
            $this->situacao = 'abertos';
        }
        $this->resetPage();
    }

    /**
     * Assume o chamado. A atualização só acontece se ninguém assumiu antes
     * (dois técnicos clicando ao mesmo tempo: só o primeiro leva).
     */
    public function assumir(int $id): void
    {
        $user = Auth::user();
        abort_unless($user->ehEquipeTi(), 403);

        $assumiu = DB::transaction(function () use ($id, $user) {
            $chamado = Chamado::whereKey($id)->whereNull('atendente_id')
                ->whereIn('status', self::statusEmAberto())->lockForUpdate()->first();
            if (! $chamado) {
                return null;
            }

            $chamado->atendente_id = $user->id;
            $chamado->atribuido_em = now();
            if ($chamado->status === StatusChamado::Aberto) {
                $chamado->status = StatusChamado::EmAtendimento;
            }
            $chamado->save();

            EventoChamado::create([
                'chamado_id' => $chamado->id, 'usuario_id' => $user->id, 'acao' => AcaoEvento::Assumido,
                'para' => (string) $user->id,
            ]);

            return $chamado;
        });

        if ($assumiu) {
            $this->aviso = "Você assumiu o chamado #{$assumiu->numero}.";
            $this->avisoErro = false;
        } else {
            $quem = Chamado::with('atendente')->find($id)?->atendente?->nome;
            $this->aviso = $quem ? "$quem já assumiu esse chamado." : 'Esse chamado não está mais disponível.';
            $this->avisoErro = true;
        }
    }

    public static function statusEmAberto(): array
    {
        return [StatusChamado::Aberto, StatusChamado::EmAtendimento, StatusChamado::AguardandoFuncionario];
    }

    private function base(): Builder
    {
        $q = Chamado::query()->when($this->soMeus, fn ($q) => $q->where('atendente_id', Auth::id()));

        return match ($this->situacao) {
            'encerrados' => $q->whereIn('status', [StatusChamado::Resolvido, StatusChamado::Fechado]),
            'todos' => $q,
            default => $q->whereIn('status', self::statusEmAberto()),
        };
    }

    private function aplicarAba(Builder $q, string $aba): Builder
    {
        return match ($aba) {
            'sem_atendente' => $q->whereNull('atendente_id'),
            'meus' => $q->where('atendente_id', Auth::id()),
            'estourados' => $q->whereIn('status', [StatusChamado::Aberto, StatusChamado::EmAtendimento])
                ->whereNotNull('solucao_ate')->where('solucao_ate', '<', now()),
            default => $q,
        };
    }

    public function render()
    {
        $contagens = collect(array_keys($this->abas()))
            ->mapWithKeys(fn ($aba) => [$aba => $this->aplicarAba($this->base(), $aba)->count()]);

        $busca = trim(ltrim($this->busca, '#'));
        $prioridades = array_map(fn (Prioridade $p) => $p->value, [Prioridade::Urgente, Prioridade::Alta, Prioridade::Normal, Prioridade::Baixa]);
        $casoPrioridade = 'CASE prioridade '.collect($prioridades)->map(fn ($p, $i) => "WHEN '$p' THEN $i")->implode(' ').' ELSE 9 END';

        $consulta = $this->aplicarAba($this->base(), $this->aba)
            ->with(['solicitante', 'setor', 'tipoChamado', 'atendente'])
            ->when($busca !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('numero', 'like', "%$busca%")
                ->orWhere('assunto', 'like', "%$busca%")
                ->orWhereHas('solicitante', fn ($p) => $p->where('nome', 'like', "%$busca%")->orWhere('email', 'like', "%$busca%"))));

        // Fora da fila em aberto, o prazo não faz sentido: "Prazo" vira "mais recentes".
        $ordem = $this->situacao !== 'abertos' && $this->ordem === 'prazo' ? 'recentes' : $this->ordem;
        match ($ordem) {
            'prioridade' => $consulta->orderByRaw($casoPrioridade)->oldest(),
            'recentes' => $consulta->latest(),
            'antigos' => $consulta->oldest(),
            // Prazo: os que vencem primeiro; sem prazo no fim, por prioridade.
            default => $consulta->orderByRaw('CASE WHEN solucao_ate IS NULL THEN 1 ELSE 0 END')
                ->orderBy('solucao_ate')->orderByRaw($casoPrioridade)->oldest(),
        };

        return view('livewire.painel.fila', [
            'chamados' => $consulta->paginate(8),
            'contagens' => $contagens,
            'abas' => $this->abas(),
        ]);
    }

    /** Texto e cor da coluna Prazo. */
    /** Quando o chamado foi aberto: "Hoje, 10h50", "Ontem, 16h", "18/12, 9h05" ou "18/12/2025". */
    public static function aberto(Chamado $chamado): string
    {
        $data = $chamado->created_at;
        $hora = $data->format('G').'h'.($data->minute ? $data->format('i') : '');

        return match (true) {
            $data->isToday() => 'Hoje, '.$hora,
            $data->isYesterday() => 'Ontem, '.$hora,
            $data->isCurrentYear() => $data->format('d/m').', '.$hora,
            default => $data->format('d/m/Y'),
        };
    }

    public static function prazo(Chamado $chamado): array
    {
        if ($chamado->status === StatusChamado::Fechado) {
            return ['Fechado em '.($chamado->fechado_em ?? $chamado->updated_at)->format('d/m'), 'text-slate-500 dark:text-zinc-400'];
        }
        if ($chamado->status === StatusChamado::Resolvido) {
            return ['Resolvido em '.($chamado->resolvido_em ?? $chamado->updated_at)->format('d/m'), 'text-slate-500 dark:text-zinc-400'];
        }
        if ($chamado->status->pausaSla()) {
            return ['Pausado', 'text-slate-500 dark:text-zinc-400'];
        }
        if (! $chamado->solucao_ate) {
            return ['—', 'text-slate-400 dark:text-zinc-500'];
        }

        $prazo = $chamado->solucao_ate;
        if ($prazo->isPast()) {
            return ['Estourado há '.$prazo->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE, short: true), 'font-semibold text-orange-700 dark:text-orange-400'];
        }
        if ($prazo->diffInMinutes(now(), true) <= 60) {
            return ['Vence em '.$prazo->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE, short: true), 'font-semibold text-orange-700 dark:text-orange-400'];
        }

        return [match (true) {
            $prazo->isToday() => 'Hoje, '.$prazo->format('H').'h'.($prazo->minute ? $prazo->format('i') : ''),
            $prazo->isTomorrow() => 'Amanhã, '.$prazo->format('H').'h'.($prazo->minute ? $prazo->format('i') : ''),
            default => $prazo->format('d/m'),
        }, ''];
    }
}

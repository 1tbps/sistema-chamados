<?php

namespace App\Livewire\Painel;

use App\Enums\AcaoEvento;
use App\Enums\Origem;
use App\Enums\Perfil;
use App\Enums\Prioridade;
use App\Enums\StatusChamado;
use App\Enums\TipoMensagem;
use App\Models\Chamado;
use App\Models\EventoChamado;
use App\Models\Mensagem;
use App\Models\RespostaPronta;
use App\Support\Avisos;
use App\Support\BuscaArtigos;
use App\Support\BuscaParecidos;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Tela de atendimento do chamado no painel da TI: conversa completa (com notas
 * internas), responder, nota interna, assumir, transferir, prioridade e resolver.
 */
class AtendimentoChamado extends Component
{
    use \App\Livewire\Concerns\RecebeAnexos;

    #[Locked]
    public int $chamadoId;

    /** 'resposta' (o funcionário vê) ou 'nota' (só a TI vê). */
    public string $modo = 'resposta';

    public string $texto = '';

    /** O que fazer com o status depois de responder. */
    public string $depois = 'manter';

    public bool $resolvendo = false;

    public string $solucao = '';

    public bool $transferindo = false;

    public bool $mesclando = false;

    public string $mesclarCom = '';

    public ?int $transferirPara = null;

    public ?string $aviso = null;

    public function mount(Chamado $chamado): void
    {
        abort_unless(Auth::user()->ehEquipeTi(), 403);
        $this->chamadoId = $chamado->id;
    }

    private function chamado(): Chamado
    {
        return Chamado::findOrFail($this->chamadoId);
    }

    private function registrar(Chamado $chamado, AcaoEvento $acao, ?string $de = null, ?string $para = null, ?array $dados = null): void
    {
        EventoChamado::create([
            'chamado_id' => $chamado->id, 'usuario_id' => Auth::id(), 'acao' => $acao,
            'de' => $de, 'para' => $para, 'dados' => $dados,
        ]);
    }

    private function mudarStatus(Chamado $chamado, StatusChamado $para): void
    {
        if ($chamado->status === $para) {
            return;
        }
        $de = $chamado->status;
        $chamado->status = $para;
        if ($para === StatusChamado::Resolvido) {
            $chamado->resolvido_em = now();
        }
        $chamado->save();
        $this->registrar($chamado, AcaoEvento::StatusAlterado, $de->value, $para->value);
    }

    /** Quem mexe num chamado sem atendente passa a ser o atendente. */
    private function assumirSeLivre(Chamado $chamado): void
    {
        if ($chamado->atendente_id) {
            return;
        }
        $chamado->atendente_id = Auth::id();
        $chamado->atribuido_em = now();
        if ($chamado->status === StatusChamado::Aberto) {
            $chamado->status = StatusChamado::EmAtendimento;
        }
        $chamado->save();
        $this->registrar($chamado, AcaoEvento::Assumido, null, (string) Auth::id());
    }

    public function assumir(): void
    {
        DB::transaction(function () {
            $chamado = Chamado::whereKey($this->chamadoId)->lockForUpdate()->firstOrFail();
            if ($chamado->atendente_id) {
                $this->aviso = $chamado->atendente->nome.' já assumiu esse chamado.';

                return;
            }
            $this->assumirSeLivre($chamado);
            $this->aviso = null;
        });
    }

    /** Insere uma resposta pronta no texto (com nome, número etc. já trocados). */
    public function usarResposta(int $id): void
    {
        $resposta = RespostaPronta::where('ativo', true)->findOrFail($id);
        $texto = $resposta->aplicar($this->chamado()->load(['solicitante', 'setor']), Auth::user());
        $this->modo = 'resposta';
        $this->texto = trim($this->texto) === '' ? $texto : rtrim($this->texto)."\n\n".$texto;
    }

    /** "Usar como nota": copia a solução de um atendimento parecido para uma nota interna. */
    public function usarComoNota(int $id): void
    {
        $parecido = Chamado::with('atendente')->whereNotNull('solucao')->findOrFail($id);
        $texto = "Atendimento parecido #{$parecido->numero}"
            .($parecido->atendente ? " ({$parecido->atendente->nome})" : '')
            .": {$parecido->solucao}";
        $this->modo = 'nota';
        $this->texto = trim($this->texto) === '' ? $texto : rtrim($this->texto)."\n\n".$texto;
    }

    public function enviar(): void
    {
        $this->validate([
            'texto' => ['required', 'string', 'min:2', 'max:10000'],
            'modo' => ['required', Rule::in(['resposta', 'nota'])],
            'depois' => ['required', Rule::in(['manter', 'aguardar', 'resolver'])],
        ], [], ['texto' => $this->modo === 'nota' ? 'nota interna' : 'resposta']);
        $this->validarAnexos();

        $chamado = $this->chamado();
        abort_if($chamado->status === StatusChamado::Fechado, 403, 'Chamado fechado.');

        DB::transaction(function () use ($chamado) {
            $nota = $this->modo === 'nota';
            $mensagem = Mensagem::create([
                'chamado_id' => $chamado->id,
                'autor_id' => Auth::id(),
                'tipo' => $nota ? TipoMensagem::NotaInterna : TipoMensagem::Resposta,
                'corpo' => trim($this->texto),
                'origem' => Origem::Painel,
            ]);
            \App\Support\Anexos::guardar($this->arquivos, $chamado, Auth::user(), $mensagem);

            if ($nota) {
                return;
            }

            $this->assumirSeLivre($chamado);
            $chamado->primeira_resposta_em ??= now();
            $chamado->save();

            match ($this->depois) {
                'aguardar' => $this->mudarStatus($chamado, StatusChamado::AguardandoFuncionario),
                'resolver' => $this->resolverCom($chamado, trim($this->texto)),
                default => $chamado->status === StatusChamado::Aberto
                    ? $this->mudarStatus($chamado, StatusChamado::EmAtendimento) : null,
            };
        });

        if ($this->modo === 'resposta') {
            $chamado->refresh();
            $chamado->status === StatusChamado::Resolvido
                ? Avisos::chamadoResolvido($chamado)
                : Avisos::respostaDaTi($chamado, $this->texto);
        }
        $this->reset('texto', 'depois', 'arquivos', 'novos');
    }

    public function resolver(): void
    {
        $this->validate(['solucao' => ['required', 'string', 'min:5', 'max:5000']], [], ['solucao' => 'solução']);
        $chamado = $this->chamado();
        abort_if($chamado->status === StatusChamado::Fechado, 403);

        DB::transaction(function () use ($chamado) {
            $this->assumirSeLivre($chamado);
            $this->resolverCom($chamado, trim($this->solucao));
        });
        Avisos::chamadoResolvido($chamado);

        $this->reset('resolvendo', 'solucao');
    }

    private function resolverCom(Chamado $chamado, string $solucao): void
    {
        $chamado->solucao = $solucao;
        $this->mudarStatus($chamado, StatusChamado::Resolvido);
        $chamado->save();
    }

    public function transferir(): void
    {
        $this->validate([
            'transferirPara' => ['required', Rule::exists('users', 'id')
                ->whereIn('perfil', [Perfil::Tecnico->value, Perfil::Coordenador->value, Perfil::Administrador->value])
                ->where('situacao', 'ativo')],
        ], [], ['transferirPara' => 'técnico']);

        $chamado = $this->chamado();
        $de = $chamado->atendente;
        $para = User::findOrFail($this->transferirPara);
        if ($de?->id === $para->id) {
            $this->reset('transferindo', 'transferirPara');

            return;
        }

        $chamado->atendente_id = $para->id;
        $chamado->atribuido_em = now();
        if ($chamado->status === StatusChamado::Aberto) {
            $chamado->status = StatusChamado::EmAtendimento;
        }
        $chamado->save();
        $this->registrar($chamado, AcaoEvento::Transferido, $de?->nome, $para->nome);
        Avisos::atribuido($chamado, $para);

        $this->reset('transferindo', 'transferirPara');
    }

    /**
     * Junta este chamado (repetido) a outro em aberto sobre o mesmo problema.
     * Este é fechado e aponta para o principal; a conversa continua no principal.
     */
    public function mesclar(): void
    {
        $numero = trim(ltrim($this->mesclarCom, '#'));
        $this->validate(['mesclarCom' => ['required', 'string', 'max:20']], [], ['mesclarCom' => 'número do chamado']);

        $repetido = $this->chamado();
        $principal = Chamado::where('numero', $numero)->first();
        $erro = match (true) {
            ! $principal => "Não existe o chamado #$numero.",
            $principal->id === $repetido->id => 'Escolha outro chamado, não este mesmo.',
            $principal->mesclado_em_id !== null => "O #{$principal->numero} já foi juntado a outro chamado.",
            ! $principal->status->emAberto() => "O #{$principal->numero} não está em aberto.",
            $repetido->status === StatusChamado::Fechado => 'Este chamado já está encerrado.',
            default => null,
        };
        if ($erro) {
            $this->addError('mesclarCom', $erro);

            return;
        }

        DB::transaction(function () use ($repetido, $principal) {
            // Quem já estava juntado a este passa a apontar para o principal.
            Chamado::where('mesclado_em_id', $repetido->id)->update(['mesclado_em_id' => $principal->id]);

            Mensagem::create([
                'chamado_id' => $principal->id, 'autor_id' => Auth::id(), 'tipo' => TipoMensagem::NotaInterna, 'origem' => Origem::Painel,
                'corpo' => "Chamado #{$repetido->numero} juntado a este ({$repetido->solicitante?->nome}, {$repetido->setor?->sigla}): {$repetido->assunto}\n\n{$repetido->descricao}",
            ]);
            $this->registrar($principal, AcaoEvento::Mesclado, $repetido->numero, $principal->numero);

            $repetido->mesclado_em_id = $principal->id;
            $repetido->fechado_em = now();
            $this->mudarStatus($repetido, StatusChamado::Fechado);
            $this->registrar($repetido, AcaoEvento::Mesclado, $repetido->numero, $principal->numero);
        });

        Avisos::chamadoMesclado($repetido->fresh(), $principal);
        $this->reset('mesclando', 'mesclarCom');
    }

    public function mudarPrioridade(string $valor): void
    {
        $nova = Prioridade::from($valor);
        $chamado = $this->chamado();
        if ($chamado->prioridade === $nova) {
            return;
        }
        $de = $chamado->prioridade;
        $chamado->prioridade = $nova;
        $chamado->save();
        $this->registrar($chamado, AcaoEvento::PrioridadeAlterada, $de->value, $nova->value);
    }

    /** Reabre um chamado resolvido (ex.: o problema voltou e a pessoa ligou). */
    public function reabrir(): void
    {
        $chamado = $this->chamado();
        if (! in_array($chamado->status, [StatusChamado::Resolvido, StatusChamado::Fechado], true)) {
            return;
        }
        $de = $chamado->status;
        $chamado->status = $chamado->atendente_id ? StatusChamado::EmAtendimento : StatusChamado::Aberto;
        $chamado->resolvido_em = null;
        $chamado->fechado_em = null;
        $chamado->save();
        $this->registrar($chamado, AcaoEvento::Reaberto, $de->value, $chamado->status->value);
    }

    /** Outras pessoas da TI com a tela aberta nos últimos 60 s ("também está vendo agora"). */
    private function quemEstaVendo(): Collection
    {
        $chave = "vendo-chamado.{$this->chamadoId}";
        $vendo = collect(Cache::get($chave, []))->filter(fn ($quando) => $quando > now()->subSeconds(60)->timestamp);
        $vendo[Auth::id()] = now()->timestamp;
        Cache::put($chave, $vendo->all(), 120);

        $outros = $vendo->keys()->reject(fn ($id) => $id === Auth::id());

        return $outros->isEmpty() ? collect() : User::whereIn('id', $outros)->get();
    }

    /** Conversa completa, com notas internas e todos os eventos. */
    private function linhaDoTempo(Chamado $chamado): Collection
    {
        $mensagens = $chamado->mensagens()->with(['autor', 'anexos'])->get()
            ->map(fn ($m) => ['tipo' => 'mensagem', 'quando' => $m->created_at, 'ordem' => 1, 'item' => $m]);
        $eventos = $chamado->eventos()->with('usuario')->where('acao', '!=', AcaoEvento::Aberto)->get()
            ->map(fn ($e) => ['tipo' => 'evento', 'quando' => $e->created_at, 'ordem' => 0, 'item' => $e]);

        return $mensagens->concat($eventos)->sortBy([['quando', 'asc'], ['ordem', 'asc']])->values();
    }

    /** Frase do evento para a equipe ("Chamado atribuído a Carlos Teixeira"). */
    public static function textoEvento(EventoChamado $evento): string
    {
        $quem = $evento->usuario?->nome ?? 'Sistema';
        $status = fn (?string $v) => StatusChamado::tryFrom((string) $v)?->rotulo() ?? $v;
        $prioridade = fn (?string $v) => Prioridade::tryFrom((string) $v)?->rotulo() ?? $v;

        return match ($evento->acao) {
            AcaoEvento::Assumido => "Chamado atribuído a $quem",
            AcaoEvento::Transferido => 'Transferido '.($evento->de ? "de {$evento->de} " : '')."para {$evento->para} por $quem",
            AcaoEvento::PrioridadeAlterada => "Prioridade alterada de {$prioridade($evento->de)} para {$prioridade($evento->para)} por $quem",
            AcaoEvento::StatusAlterado => "Status: {$status($evento->de)} → {$status($evento->para)} ($quem)",
            AcaoEvento::Reaberto => "Reaberto por $quem",
            AcaoEvento::SlaEstourado => 'Prazo de solução estourado',
            AcaoEvento::Mesclado => "#{$evento->de} juntado ao #{$evento->para} por $quem",
            AcaoEvento::Escolhido => "$quem escolheu {$evento->para} para atender",
            AcaoEvento::VoltouParaFila => 'Voltou para a fila geral: '.($evento->de ?? 'o técnico escolhido').' não respondeu no prazo',
            default => $evento->acao->rotulo().' · '.$quem,
        };
    }

    public function render()
    {
        $chamado = $this->chamado()->load(['solicitante.setor', 'setor', 'tipoChamado', 'atendente', 'anexos', 'mescladoEm', 'mesclados.solicitante', 'valoresCampos.campo']);

        return view('livewire.painel.atendimento-chamado', [
            'chamado' => $chamado,
            'linha' => $this->linhaDoTempo($chamado),
            'vendo' => $this->quemEstaVendo(),
            'tecnicos' => User::whereIn('perfil', [Perfil::Tecnico, Perfil::Coordenador, Perfil::Administrador])
                ->where('situacao', 'ativo')->orderBy('nome')->get(),
            'parecidos' => BuscaParecidos::para($chamado),
            'artigos' => BuscaArtigos::sugerir($chamado->assunto.' '.$chamado->descricao, $chamado->tipo_chamado_id, limite: 3, incluirInternos: true),
            'respostasProntas' => RespostaPronta::where('ativo', true)
                ->orderByRaw('CASE WHEN tipo_chamado_id = ? THEN 0 WHEN tipo_chamado_id IS NULL THEN 1 ELSE 2 END', [$chamado->tipo_chamado_id])
                ->orderBy('ordem')->orderBy('titulo')->get(),
            'anteriores' => Chamado::where('solicitante_id', $chamado->solicitante_id)->whereKeyNot($chamado->id)->count(),
        ]);
    }
}

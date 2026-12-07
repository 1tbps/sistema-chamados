<?php

namespace App\Livewire\Portal;

use App\Enums\AcaoEvento;
use App\Enums\Origem;
use App\Enums\StatusChamado;
use App\Enums\TipoMensagem;
use App\Models\Chamado;
use App\Models\EventoChamado;
use App\Models\Mensagem;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Acompanhar chamado (portal): etapas, conversa com a TI, responder e encerrar.
 * O funcionário só vê os próprios chamados e nunca vê as notas internas.
 */
class AcompanharChamado extends Component
{
    use \App\Livewire\Concerns\RecebeAnexos;

    #[Locked]
    public int $chamadoId;

    public string $resposta = '';

    public function mount(Chamado $chamado): void
    {
        abort_unless($chamado->solicitante_id === Auth::id(), 404);
        $this->chamadoId = $chamado->id;
    }

    private function chamado(): Chamado
    {
        return Chamado::where('solicitante_id', Auth::id())->findOrFail($this->chamadoId);
    }

    public function responder(): void
    {
        $this->validate(['resposta' => ['required', 'string', 'min:2', 'max:5000']], [], ['resposta' => 'resposta']);
        $this->validarAnexos();
        $chamado = $this->chamado();
        abort_if($chamado->status === StatusChamado::Fechado, 403, 'Chamado fechado.');
        $reaberto = $chamado->status === StatusChamado::Resolvido;

        DB::transaction(function () use ($chamado) {
            $mensagem = Mensagem::create([
                'chamado_id' => $chamado->id,
                'autor_id' => Auth::id(),
                'tipo' => TipoMensagem::Resposta,
                'corpo' => trim($this->resposta),
                'origem' => Origem::Portal,
            ]);
            \App\Support\Anexos::guardar($this->arquivos, $chamado, Auth::user(), $mensagem);

            // Respondeu o que a TI pediu, ou disse que não resolveu: volta para a TI.
            if ($chamado->status === StatusChamado::AguardandoFuncionario) {
                $this->mudarStatus($chamado, $this->statusDeVolta($chamado));
            } elseif ($chamado->status === StatusChamado::Resolvido) {
                $this->reabrir($chamado);
            }
        });

        \App\Support\Avisos::respostaDoFuncionario($chamado, $this->resposta, $reaberto);
        $this->reset('resposta', 'arquivos', 'novos');
    }

    /** "Sim, pode encerrar": o próprio funcionário fecha o chamado. */
    public function encerrar(): void
    {
        $chamado = $this->chamado();
        if ($chamado->status === StatusChamado::Fechado) {
            return;
        }

        $chamado->resolvido_em ??= now();
        $chamado->fechado_em = now();
        $this->mudarStatus($chamado, StatusChamado::Fechado, ['por' => 'solicitante']);
    }

    /** "Não, ainda não resolveu": reabre um chamado que a TI marcou como resolvido. */
    public function naoResolveu(): void
    {
        $chamado = $this->chamado();
        if ($chamado->status === StatusChamado::Resolvido) {
            $this->reabrir($chamado);
            \App\Support\Avisos::respostaDoFuncionario($chamado, 'Disse que o problema ainda não foi resolvido.', reaberto: true);
        }
    }

    private function reabrir(Chamado $chamado): void
    {
        $de = $chamado->status;
        $chamado->status = $this->statusDeVolta($chamado);
        $chamado->resolvido_em = null;
        $chamado->save();

        EventoChamado::create([
            'chamado_id' => $chamado->id, 'usuario_id' => Auth::id(), 'acao' => AcaoEvento::Reaberto,
            'de' => $de->value, 'para' => $chamado->status->value,
        ]);
    }

    private function statusDeVolta(Chamado $chamado): StatusChamado
    {
        return $chamado->atendente_id ? StatusChamado::EmAtendimento : StatusChamado::Aberto;
    }

    private function mudarStatus(Chamado $chamado, StatusChamado $para, array $dados = []): void
    {
        $de = $chamado->status;
        $chamado->status = $para;
        $chamado->save();

        EventoChamado::create([
            'chamado_id' => $chamado->id, 'usuario_id' => Auth::id(), 'acao' => AcaoEvento::StatusAlterado,
            'de' => $de->value, 'para' => $para->value, 'dados' => $dados ?: null,
        ]);
    }

    /**
     * Conversa em ordem: mensagens visíveis e eventos do histórico.
     * Notas internas e eventos internos (SLA) não aparecem no portal.
     */
    private function linhaDoTempo(Chamado $chamado): Collection
    {
        $mensagens = $chamado->mensagens()->visiveisAoFuncionario()->with(['autor', 'anexos'])->get()
            ->map(fn ($m) => ['tipo' => 'mensagem', 'quando' => $m->created_at, 'ordem' => 1, 'item' => $m]);

        $eventos = $chamado->eventos()->with('usuario')
            ->whereNotIn('acao', [AcaoEvento::Aberto, AcaoEvento::SlaEstourado])->get()
            ->map(fn ($e) => ['tipo' => 'evento', 'quando' => $e->created_at, 'ordem' => 0, 'item' => $e]);

        return $mensagens->concat($eventos)->sortBy([['quando', 'asc'], ['ordem', 'asc']])->values(); // no mesmo segundo, o evento vem antes
    }

    /** Frase do evento, do ponto de vista de quem abriu o chamado. */
    public static function textoEvento(EventoChamado $evento): string
    {
        $quem = $evento->usuario_id === Auth::id() ? 'Você' : ($evento->usuario?->nome ?? 'O sistema');
        $daTi = $evento->usuario_id === Auth::id() || ! $evento->usuario ? '' : ', da TI,';
        $status = fn (?string $v) => $v ? (StatusChamado::tryFrom($v)?->rotulo() ?? $v) : '';

        return match ($evento->acao) {
            AcaoEvento::Assumido => "$quem$daTi assumiu o seu chamado",
            AcaoEvento::Transferido => 'O chamado foi passado para '.($evento->para ?? 'outro técnico'),
            AcaoEvento::Reaberto => "$quem reabriu o chamado",
            AcaoEvento::StatusAlterado => $evento->para === StatusChamado::Fechado->value
                ? "$quem encerrou o chamado"
                : 'Status alterado para '.$status($evento->para),
            AcaoEvento::PrioridadeAlterada => 'Prioridade alterada para '.(\App\Enums\Prioridade::tryFrom((string) $evento->para)?->rotulo() ?? $evento->para),
            AcaoEvento::TipoAlterado => 'Tipo do problema alterado',
            AcaoEvento::Mesclado => 'Chamado juntado a outro sobre o mesmo problema',
            AcaoEvento::Escolhido => "$quem escolheu {$evento->para} para atender",
            AcaoEvento::VoltouParaFila => 'O chamado passou para a equipe toda, para ser atendido mais rápido',
            default => $evento->acao->rotulo(),
        };
    }

    public function render()
    {
        $chamado = $this->chamado()->load(['tipoChamado', 'setor', 'atendente', 'abertoPor', 'anexos', 'mescladoEm', 'ultimaResposta', 'valoresCampos.campo']);

        $ultimaDoAtendente = $chamado->atendente_id
            ? $chamado->mensagens()->visiveisAoFuncionario()->where('autor_id', $chamado->atendente_id)->latest('id')->first()
            : null;

        return view('livewire.portal.acompanhar-chamado', [
            'chamado' => $chamado,
            'linha' => $this->linhaDoTempo($chamado),
            'ultimaDoAtendente' => $ultimaDoAtendente,
        ]);
    }
}

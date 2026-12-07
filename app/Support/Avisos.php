<?php

namespace App\Support;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Models\Chamado;
use App\Models\User;
use App\Notifications\Aviso;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Quem recebe cada aviso. Quem fez a ação nunca é avisado dela mesma.
 * E-mail só para o funcionário (respostas da TI, solução, acesso liberado);
 * a equipe da TI acompanha pelo sininho.
 */
class Avisos
{
    /** Equipe da TI ativa, menos quem fez a ação. */
    private static function equipe(): Collection
    {
        return User::where('perfil', '!=', Perfil::Funcionario)
            ->where('situacao', SituacaoCadastro::Ativo)
            ->whereKeyNot(Auth::id() ?? 0)
            ->get();
    }

    private static function enviar(iterable|User|null $para, Aviso $aviso): void
    {
        $destinatarios = collect($para instanceof User ? [$para] : ($para ?? []))
            ->filter(fn ($u) => $u && $u->id !== Auth::id() && $u->situacao === SituacaoCadastro::Ativo);
        if ($destinatarios->isNotEmpty()) {
            Notification::send($destinatarios, $aviso);
        }
    }

    private static function resumo(string $texto, int $limite = 140): string
    {
        return Str::limit(preg_replace('/\s+/', ' ', trim($texto)), $limite);
    }

    // ---- Para a equipe da TI (sininho) ----

    public static function chamadoAberto(Chamado $chamado, ?User $exceto = null): void
    {
        $chamado->loadMissing(['solicitante', 'setor']);
        self::enviar(self::equipe()->reject(fn ($u) => $u->id === $exceto?->id), new Aviso(
            "Novo chamado #{$chamado->numero}",
            "{$chamado->solicitante?->nome} ({$chamado->setor?->sigla}): {$chamado->assunto} · prioridade ".mb_strtolower($chamado->prioridade->rotulo()),
            route('painel.chamado', $chamado), tipo: 'chamado_aberto', prioridade: $chamado->prioridade->value,
        ));
    }

    /** O funcionário respondeu ou reabriu: avisa o atendente (ou a equipe, se ninguém atende). */
    public static function respostaDoFuncionario(Chamado $chamado, string $texto, bool $reaberto = false): void
    {
        $chamado->loadMissing(['solicitante', 'atendente']);
        $para = $chamado->atendente ?? self::equipe();
        self::enviar($para, new Aviso(
            ($reaberto ? 'Chamado reaberto' : 'Nova resposta')." #{$chamado->numero}",
            "{$chamado->solicitante?->nome}: ".self::resumo($texto),
            route('painel.chamado', $chamado), tipo: 'resposta_funcionario',
        ));
    }

    public static function atribuido(Chamado $chamado, User $tecnico): void
    {
        self::enviar($tecnico, new Aviso(
            "Chamado #{$chamado->numero} passado para você",
            (Auth::user()?->nome ?? 'A equipe')." passou para você: {$chamado->assunto}",
            route('painel.chamado', $chamado), tipo: 'atribuido',
        ));
    }

    /** O funcionário escolheu este técnico ao abrir o chamado (toca como chamado novo). */
    public static function escolhido(Chamado $chamado, User $tecnico): void
    {
        $chamado->loadMissing(['solicitante', 'setor']);
        self::enviar($tecnico, new Aviso(
            "Novo chamado #{$chamado->numero}: você foi escolhido",
            "{$chamado->solicitante?->nome} ({$chamado->setor?->sigla}) escolheu você para atender: {$chamado->assunto}",
            route('painel.chamado', $chamado), tipo: 'chamado_aberto', prioridade: $chamado->prioridade->value,
        ));
    }

    /** O técnico escolhido não respondeu no prazo: o chamado voltou para a fila geral. */
    public static function voltouParaFila(Chamado $chamado, User $tecnico): void
    {
        $aviso = new Aviso(
            "Chamado #{$chamado->numero} voltou para a fila",
            "{$tecnico->nome} foi escolhido, mas não respondeu no prazo: “{$chamado->assunto}” está livre para quem puder atender.",
            route('painel.chamado', $chamado), tipo: 'voltou_para_fila',
        );
        self::enviar(self::equipe()->push($tecnico)->unique('id'), $aviso);
    }

    public static function slaEstourado(Chamado $chamado): void
    {
        $chamado->loadMissing('atendente');
        self::enviar($chamado->atendente ?? self::equipe(), new Aviso(
            "Prazo estourado #{$chamado->numero}",
            "O prazo de solução de “{$chamado->assunto}” estourou.",
            route('painel.chamado', $chamado), tipo: 'sla_estourado',
        ));
    }

    public static function cadastroPendente(User $pessoa): void
    {
        $pessoa->loadMissing('setor');
        self::enviar(self::equipe(), new Aviso(
            'Cadastro aguardando aprovação',
            "{$pessoa->nome} ({$pessoa->email}, {$pessoa->setor?->sigla}) pediu acesso.",
            route('painel.cadastros'), tipo: 'cadastro_pendente',
        ));
    }

    // ---- Para o funcionário (sininho + e-mail) ----

    public static function respostaDaTi(Chamado $chamado, string $texto): void
    {
        $chamado->loadMissing('solicitante');
        self::enviar($chamado->solicitante, new Aviso(
            "A TI respondeu o chamado #{$chamado->numero}",
            (Auth::user()?->nome ?? 'A TI').': '.self::resumo($texto, 400),
            route('portal.chamado', $chamado), email: true, tipo: 'resposta_ti',
        ));
    }

    public static function chamadoAbertoPelaTi(Chamado $chamado): void
    {
        $chamado->loadMissing('solicitante');
        self::enviar($chamado->solicitante, new Aviso(
            "A TI abriu o chamado #{$chamado->numero} para você",
            (Auth::user()?->nome ?? 'A TI')." registrou: {$chamado->assunto}. Você pode acompanhar e responder pelo sistema.",
            route('portal.chamado', $chamado), email: true, tipo: 'aberto_pela_ti',
        ));
    }

    public static function chamadoResolvido(Chamado $chamado): void
    {
        $chamado->loadMissing('solicitante');
        self::enviar($chamado->solicitante, new Aviso(
            "Chamado #{$chamado->numero} resolvido",
            "A TI marcou “{$chamado->assunto}” como resolvido. Confira se funcionou e confirme para encerrar, ou responda se ainda não resolveu.",
            route('portal.chamado', $chamado), email: true, tipo: 'resolvido',
        ));

        // Quem teve o chamado juntado a este também fica sabendo.
        foreach ($chamado->mesclados()->with('solicitante')->get()->unique('solicitante_id') as $repetido) {
            if ($repetido->solicitante_id === $chamado->solicitante_id) {
                continue;
            }
            self::enviar($repetido->solicitante, new Aviso(
                "Chamado #{$repetido->numero} resolvido",
                "O problema “{$repetido->assunto}” foi resolvido pela TI junto com o chamado #{$chamado->numero}. Se ainda não funcionar, abra um novo chamado.",
                route('portal.chamado', $repetido), email: true, tipo: 'resolvido',
            ));
        }
    }

    public static function chamadoMesclado(Chamado $repetido, Chamado $principal): void
    {
        $repetido->loadMissing('solicitante');
        self::enviar($repetido->solicitante, new Aviso(
            "Chamado #{$repetido->numero} juntado a outro",
            "A TI viu que “{$repetido->assunto}” é o mesmo problema do chamado #{$principal->numero} e vai tratar os dois juntos. Você será avisado quando for resolvido.",
            route('portal.chamado', $repetido), email: true, tipo: 'mesclado',
        ));
    }

    public static function cadastroAprovado(User $pessoa): void
    {
        self::enviar($pessoa, new Aviso(
            'Seu acesso foi liberado',
            'A TI confirmou o seu cadastro. Você já pode abrir e acompanhar chamados.',
            route('portal'), email: true, tipo: 'cadastro_aprovado',
        ));
    }
}

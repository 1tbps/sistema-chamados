<?php

namespace App\Models;

use App\Enums\Perfil;
use App\Enums\SituacaoCadastro;
use App\Enums\TipoConta;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Pessoa que usa o sistema: funcionário, técnico, coordenador ou administrador. */
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'nome', 'email', 'email_aviso', 'google_id', 'usuario_ad', 'foto_url', 'password', 'trocar_senha', 'tipo_conta', 'perfil',
        'situacao', 'setor_id', 'ramal', 'aparece_na_escolha', 'ausente', 'ausente_ate', 'aprovado_por_id', 'aprovado_em', 'motivo_recusa',
        'tema', 'cor', 'ultimo_acesso_em',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'trocar_senha' => 'boolean',
            'tipo_conta' => TipoConta::class,
            'perfil' => Perfil::class,
            'situacao' => SituacaoCadastro::class,
            'aprovado_em' => 'datetime',
            'ultimo_acesso_em' => 'datetime',
            'aparece_na_escolha' => 'boolean',
            'ausente' => 'boolean',
            'ausente_ate' => 'date',
        ];
    }

    /**
     * Para onde vão os avisos por e-mail: o e-mail para avisos, se a TI preencheu;
     * senão o e-mail da conta, menos quando ele é só o usuário da rede (não recebe
     * mensagens) ou um usuário sem @. Null = só o aviso no sininho.
     */
    /** Aparelhos com as notificações no celular ativadas. */
    public function pushInscricoes(): HasMany
    {
        return $this->hasMany(PushInscricao::class);
    }

    public function emailParaAvisos(): ?string
    {
        if ($this->email_aviso) {
            return $this->email_aviso;
        }
        if ($this->usuario_ad && strcasecmp($this->email, $this->usuario_ad) === 0) {
            return null;
        }

        return filter_var($this->email, FILTER_VALIDATE_EMAIL) ? $this->email : null;
    }

    /** Ausente (férias, folga, curso). A ausência termina sozinha depois da data de volta. */
    public function estaAusente(): bool
    {
        return $this->ausente && (! $this->ausente_ate || $this->ausente_ate->endOfDay()->isFuture());
    }

    /**
     * Quem o funcionário pode escolher no portal: equipe da TI ativa, marcada para
     * aparecer na escolha e que não esteja ausente.
     */
    public function scopeEscolhiveisNoPortal($query)
    {
        return $query->whereIn('perfil', [Perfil::Tecnico, Perfil::Coordenador, Perfil::Administrador])
            ->where('situacao', SituacaoCadastro::Ativo)
            ->where('aparece_na_escolha', true)
            ->where(fn ($q) => $q->where('ausente', false)
                ->orWhere(fn ($q) => $q->whereNotNull('ausente_ate')->where('ausente_ate', '<', today()->toDateString())));
    }

    /** O Laravel usa este método para saber o endereço dos e-mails de aviso. */
    public function routeNotificationForMail(): ?string
    {
        return $this->emailParaAvisos();
    }

    public function setor(): BelongsTo
    {
        return $this->belongsTo(Setor::class);
    }

    public function aprovadoPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprovado_por_id');
    }

    /** Chamados que a pessoa abriu (ou que foram abertos para ela). */
    public function chamadosSolicitados(): HasMany
    {
        return $this->hasMany(Chamado::class, 'solicitante_id');
    }

    /** Chamados que o técnico está atendendo. */
    public function chamadosAtendidos(): HasMany
    {
        return $this->hasMany(Chamado::class, 'atendente_id');
    }

    public function ehEquipeTi(): bool
    {
        return $this->perfil->ehEquipeTi();
    }

    public function estaAtivo(): bool
    {
        return $this->situacao === SituacaoCadastro::Ativo;
    }

    /** Iniciais para o avatar quando não há foto ("Maria Souza" → "MS"). */
    public function iniciais(): string
    {
        $partes = preg_split('/\s+/', trim($this->nome)) ?: [];
        $primeira = $partes[0] ?? '';
        $ultima = count($partes) > 1 ? end($partes) : '';

        return mb_strtoupper(mb_substr($primeira, 0, 1).mb_substr($ultima, 0, 1));
    }
}

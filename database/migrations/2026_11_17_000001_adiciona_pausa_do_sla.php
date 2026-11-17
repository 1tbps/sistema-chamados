<?php

use App\Enums\StatusChamado;
use App\Models\Chamado;
use App\Support\Sla;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Minutos (em horário de atendimento) que o chamado já passou pausado. Com isso
 * os prazos podem ser recalculados ao mudar a prioridade sem perder as pausas.
 * Também calcula os prazos dos chamados em aberto que ainda não tinham.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chamados', function (Blueprint $table) {
            $table->unsignedInteger('sla_pausa_min')->default(0)->after('sla_pausado_desde');
        });

        Chamado::whereNull('solucao_ate')
            ->whereIn('status', [StatusChamado::Aberto, StatusChamado::EmAtendimento, StatusChamado::AguardandoFuncionario])
            ->each(function (Chamado $chamado) {
                Sla::calcularPrazos($chamado);
                if ($chamado->status === StatusChamado::AguardandoFuncionario) {
                    $chamado->sla_pausado_desde ??= $chamado->updated_at;
                }
                $chamado->saveQuietly();
            });
    }

    public function down(): void
    {
        Schema::table('chamados', function (Blueprint $table) {
            $table->dropColumn('sla_pausa_min');
        });
    }
};

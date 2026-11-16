<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// O centro do sistema. Número no formato "2026-0157": ano + sequencial que
// recomeça a cada ano (ver App\Models\Chamado::proximoNumero).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chamados', function (Blueprint $table) {
            $table->id();
            $table->string('numero', 12)->unique();
            $table->unsignedSmallInteger('ano');
            $table->unsignedInteger('sequencial');
            $table->string('assunto', 200);
            $table->text('descricao');
            $table->foreignId('tipo_chamado_id')->constrained('tipos_chamado');
            $table->foreignId('solicitante_id')->constrained('users');
            $table->foreignId('aberto_por_id')->constrained('users');
            $table->foreignId('setor_id')->nullable()->constrained('setores');
            $table->string('ramal', 20)->nullable();
            $table->string('equipamento', 150)->nullable();
            $table->string('impede_trabalho', 10)->default('nao');
            $table->string('prioridade_sugerida', 10)->default('normal');
            $table->string('prioridade', 10)->default('normal');
            $table->string('status', 30)->default('aberto');
            $table->foreignId('atendente_id')->nullable()->constrained('users');
            $table->dateTime('atribuido_em')->nullable();
            $table->string('origem', 10)->default('portal');
            $table->dateTime('primeira_resposta_ate')->nullable();
            $table->dateTime('solucao_ate')->nullable();
            $table->dateTime('primeira_resposta_em')->nullable();
            $table->dateTime('sla_pausado_desde')->nullable();
            $table->dateTime('resolvido_em')->nullable();
            $table->dateTime('fechado_em')->nullable();
            $table->text('solucao')->nullable();
            $table->foreignId('mesclado_em_id')->nullable()->constrained('chamados');
            $table->timestamps();

            $table->unique(['ano', 'sequencial']);
            $table->index(['status', 'prioridade']);
            $table->index('solucao_ate');
        });

        // Busca de "atendimentos parecidos" (só no MariaDB/MySQL)
        if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
            Schema::table('chamados', function (Blueprint $table) {
                $table->fullText(['assunto', 'descricao', 'solucao']);
            });
        }

        // Respostas dos campos personalizados de cada chamado
        Schema::create('valores_campos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamado_id')->constrained('chamados')->cascadeOnDelete();
            $table->foreignId('campo_personalizado_id')->constrained('campos_personalizados');
            $table->text('valor')->nullable();

            $table->unique(['chamado_id', 'campo_personalizado_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('valores_campos');
        Schema::dropIfExists('chamados');
    }
};

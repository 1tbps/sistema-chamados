<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Prazos do SLA, feriados e configurações gerais.
return new class extends Migration
{
    public function up(): void
    {
        // Minutos contados em horário de atendimento (1 dia útil = 8 h = 480 min)
        Schema::create('prazos_sla', function (Blueprint $table) {
            $table->id();
            $table->string('prioridade', 10)->unique();
            $table->unsignedInteger('primeira_resposta_min');
            $table->unsignedInteger('solucao_min');
            $table->timestamps();
        });

        Schema::create('feriados', function (Blueprint $table) {
            $table->id();
            $table->date('data')->unique();
            $table->string('descricao', 100);
            $table->timestamps();
        });

        Schema::create('configuracoes', function (Blueprint $table) {
            $table->string('chave', 80)->primary();
            $table->json('valor')->nullable();
            $table->timestamps();
        });

        $agora = now();

        // Prazos iniciais do plano (ajustáveis no painel administrativo)
        foreach ([
            'urgente' => [30, 120],
            'alta' => [60, 240],
            'normal' => [240, 480],
            'baixa' => [480, 1440],
        ] as $prioridade => [$resposta, $solucao]) {
            DB::table('prazos_sla')->insert([
                'prioridade' => $prioridade, 'primeira_resposta_min' => $resposta,
                'solucao_min' => $solucao, 'created_at' => $agora, 'updated_at' => $agora,
            ]);
        }

        foreach ([
            'aparencia.nome' => 'Central de Chamados',
            'aparencia.cor_principal' => '#1D4ED8',
            'aparencia.tema_padrao' => 'claro',
            // Segunda (1) a sexta (5), das 9h às 17h
            'atendimento.horario' => ['dias' => [1, 2, 3, 4, 5], 'inicio' => '09:00', 'fim' => '17:00'],
            'login.dominios_corporativos' => [],
            'contato.ramal_ti' => null,
        ] as $chave => $valor) {
            DB::table('configuracoes')->insert([
                'chave' => $chave, 'valor' => json_encode($valor, JSON_UNESCAPED_UNICODE),
                'created_at' => $agora, 'updated_at' => $agora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('configuracoes');
        Schema::dropIfExists('feriados');
        Schema::dropIfExists('prazos_sla');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Tipos de chamado e campos extras do formulário (campos usados na Fase 3).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tipos_chamado', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 80);
            $table->string('descricao')->nullable();
            $table->string('icone', 40)->nullable();
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('campos_personalizados', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tipo_chamado_id')->nullable()->constrained('tipos_chamado');
            $table->string('rotulo', 100);
            $table->string('chave', 60);
            $table->string('tipo', 20)->default('texto');
            $table->json('opcoes')->nullable();
            $table->string('ajuda')->nullable();
            $table->boolean('obrigatorio')->default(false);
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();

            $table->unique(['tipo_chamado_id', 'chave']);
        });

        // Tipos iniciais (provisórios, ajustáveis no painel administrativo)
        $agora = now();
        $tipos = [
            ['Computador', 'Lentidão, travamento, peças, programas', 'computador'],
            ['Impressora', 'Não imprime, papel, toner, fila travada', 'impressora'],
            ['Internet e rede', 'Sem internet, Wi-Fi, ponto de rede', 'rede'],
            ['Sistemas', 'SEI, e-mail e sistemas internos', 'sistemas'],
            ['Acesso e senha', 'Senha bloqueada, acesso a pastas e sistemas', 'chave'],
            ['Outro', 'Qualquer outro assunto de TI', 'ajuda'],
        ];
        foreach ($tipos as $i => [$nome, $descricao, $icone]) {
            DB::table('tipos_chamado')->insert([
                'nome' => $nome, 'descricao' => $descricao, 'icone' => $icone,
                'ordem' => $i + 1, 'ativo' => true, 'created_at' => $agora, 'updated_at' => $agora,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('campos_personalizados');
        Schema::dropIfExists('tipos_chamado');
    }
};

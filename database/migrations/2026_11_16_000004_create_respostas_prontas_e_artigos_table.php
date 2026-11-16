<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Respostas prontas e base de conhecimento.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('respostas_prontas', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 100);
            $table->text('corpo');
            $table->foreignId('tipo_chamado_id')->nullable()->constrained('tipos_chamado');
            $table->foreignId('criado_por_id')->constrained('users');
            $table->unsignedSmallInteger('ordem')->default(0);
            $table->boolean('ativo')->default(true);
            $table->timestamps();
        });

        Schema::create('artigos', function (Blueprint $table) {
            $table->id();
            $table->string('titulo', 200);
            $table->string('slug', 220)->unique();
            $table->longText('conteudo');
            $table->string('visibilidade', 10)->default('publico');
            $table->string('situacao', 25)->default('rascunho');
            $table->foreignId('tipo_chamado_id')->nullable()->constrained('tipos_chamado');
            $table->foreignId('autor_id')->constrained('users');
            $table->foreignId('aprovado_por_id')->nullable()->constrained('users');
            $table->foreignId('chamado_origem_id')->nullable()->constrained('chamados');
            $table->dateTime('publicado_em')->nullable();
            $table->unsignedInteger('visualizacoes')->default(0);
            $table->unsignedInteger('resolveu_sem_chamado')->default(0);
            $table->timestamps();

            $table->index(['situacao', 'visibilidade']);
        });

        // Sugestão de artigos enquanto a pessoa digita (só no MariaDB/MySQL)
        if (in_array(DB::getDriverName(), ['mariadb', 'mysql'], true)) {
            Schema::table('artigos', function (Blueprint $table) {
                $table->fullText(['titulo', 'conteudo']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('artigos');
        Schema::dropIfExists('respostas_prontas');
    }
};

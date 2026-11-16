<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Conversa do chamado, histórico automático e anexos.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mensagens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamado_id')->constrained('chamados');
            $table->foreignId('autor_id')->constrained('users');
            $table->string('tipo', 15)->default('resposta');
            $table->text('corpo');
            $table->string('origem', 10)->default('portal');
            $table->timestamps();

            $table->index(['chamado_id', 'created_at']);
        });

        Schema::create('eventos_chamado', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamado_id')->constrained('chamados');
            $table->foreignId('usuario_id')->nullable()->constrained('users');
            $table->string('acao', 30);
            $table->string('de')->nullable();
            $table->string('para')->nullable();
            $table->json('dados')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->index(['chamado_id', 'created_at']);
        });

        Schema::create('anexos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('chamado_id')->constrained('chamados');
            $table->foreignId('mensagem_id')->nullable()->constrained('mensagens');
            $table->foreignId('enviado_por_id')->constrained('users');
            $table->string('nome_original');
            $table->string('caminho');
            $table->string('tipo_mime', 100);
            $table->unsignedInteger('tamanho');
            $table->dateTime('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('anexos');
        Schema::dropIfExists('eventos_chamado');
        Schema::dropIfExists('mensagens');
    }
};

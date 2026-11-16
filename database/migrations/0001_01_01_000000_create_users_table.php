<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Pessoas. Todos entram com a conta Google; só a conta de emergência
        // (tipo_conta = local) tem senha. Ver docs/banco-de-dados.md.
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('nome', 150);
            $table->string('email')->unique();
            $table->string('google_id')->nullable()->unique();
            $table->string('foto_url')->nullable();
            $table->string('password')->nullable();
            $table->string('tipo_conta', 20)->default('corporativa');
            $table->string('perfil', 20)->default('funcionario');
            $table->string('situacao', 20)->default('pendente');
            $table->foreignId('setor_id')->nullable()->constrained('setores');
            $table->string('ramal', 20)->nullable();
            $table->foreignId('aprovado_por_id')->nullable()->constrained('users');
            $table->dateTime('aprovado_em')->nullable();
            $table->string('motivo_recusa')->nullable();
            $table->string('tema', 10)->nullable();
            $table->dateTime('ultimo_acesso_em')->nullable();
            $table->rememberToken();
            $table->timestamps();

            $table->index(['perfil', 'situacao']);
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};

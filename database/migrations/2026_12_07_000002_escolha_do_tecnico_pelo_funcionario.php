<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Funcionário escolhe o técnico ao abrir o chamado (docs/escolha-do-tecnico.md):
 * quem aparece na lista, ausência do técnico e a marca no chamado.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('aparece_na_escolha')->default(true)->after('ramal');
            $table->boolean('ausente')->default(false)->after('aparece_na_escolha');
            $table->date('ausente_ate')->nullable()->after('ausente');
        });
        Schema::table('chamados', function (Blueprint $table) {
            $table->boolean('escolhido_pelo_solicitante')->default(false)->after('atribuido_em');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['aparece_na_escolha', 'ausente', 'ausente_ate']);
        });
        Schema::table('chamados', function (Blueprint $table) {
            $table->dropColumn('escolhido_pelo_solicitante');
        });
    }
};

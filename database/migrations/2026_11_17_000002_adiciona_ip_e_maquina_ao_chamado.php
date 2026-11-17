<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * De onde o chamado foi aberto pelo portal: IP do computador e o nome dele,
 * descoberto pelo DNS reverso (quando a rede interna tem esse registro).
 * Só a equipe da TI vê.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('chamados', function (Blueprint $table) {
            $table->string('ip_origem', 45)->nullable()->after('equipamento');
            $table->string('maquina', 255)->nullable()->after('ip_origem');
        });
    }

    public function down(): void
    {
        Schema::table('chamados', function (Blueprint $table) {
            $table->dropColumn(['ip_origem', 'maquina']);
        });
    }
};

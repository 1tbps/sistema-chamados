<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * E-mail para onde vão os avisos, preenchido pela TI. Na conta da rede (AD) o campo
 * email costuma ser só o usuário (ex.: d692509@rede.sp), que não recebe mensagens.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('email_aviso')->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('email_aviso');
        });
    }
};

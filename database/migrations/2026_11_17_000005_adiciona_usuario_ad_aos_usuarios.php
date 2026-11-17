<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Login pelo Active Directory: guarda o usuário da rede (userPrincipalName, ex.:
 * d692509@rede.sp), que liga a pessoa à conta do AD mesmo se o e-mail mudar.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('usuario_ad', 255)->nullable()->unique()->after('google_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['usuario_ad']);
            $table->dropColumn('usuario_ad');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Palavras-chave do artigo ("impressora, imprimir, fila, toner"), usadas para
 * sugerir o artigo enquanto a pessoa digita. Entram no índice FULLTEXT.
 */
return new class extends Migration
{
    private function mariadb(): bool
    {
        return in_array(DB::getDriverName(), ['mariadb', 'mysql'], true);
    }

    public function up(): void
    {
        Schema::table('artigos', function (Blueprint $table) {
            $table->string('palavras_chave', 255)->nullable()->after('conteudo');
        });

        if ($this->mariadb()) {
            Schema::table('artigos', function (Blueprint $table) {
                $table->dropFullText(['titulo', 'conteudo']);
                $table->fullText(['titulo', 'conteudo', 'palavras_chave']);
            });
        }
    }

    public function down(): void
    {
        if ($this->mariadb()) {
            Schema::table('artigos', function (Blueprint $table) {
                $table->dropFullText(['titulo', 'conteudo', 'palavras_chave']);
                $table->fullText(['titulo', 'conteudo']);
            });
        }
        Schema::table('artigos', function (Blueprint $table) {
            $table->dropColumn('palavras_chave');
        });
    }
};

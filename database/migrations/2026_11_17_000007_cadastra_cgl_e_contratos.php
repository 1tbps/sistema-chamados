<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Unidades criadas depois da planilha oficial (por isso sem código): a
 * Coordenadoria de Governo Local (CGL) e o setor de Contratos, que fica dentro
 * da SAS. Contratos não tem sigla oficial; segue a regra das siglas repetidas
 * (setor-unidade de cima): CONTR-SAS.
 */
return new class extends Migration
{
    private const UNIDADES = [
        ['CGL', 'COORD. DE GOVERNO LOCAL'],
        ['CONTR-SAS', 'CONTRATOS (SUPERVISAO DE ADMINISTRACAO E SUPRIMENTOS)'],
    ];

    public function up(): void
    {
        $agora = now();
        foreach (self::UNIDADES as [$sigla, $nome]) {
            DB::table('setores')->updateOrInsert(
                ['sigla' => $sigla],
                ['nome' => $nome, 'ativo' => true, 'updated_at' => $agora, 'created_at' => $agora],
            );
        }
    }

    public function down(): void
    {
        // Só apaga se nenhum chamado ou pessoa usar o setor.
        foreach (self::UNIDADES as [$sigla]) {
            $id = DB::table('setores')->where('sigla', $sigla)->value('id');
            if ($id && ! DB::table('users')->where('setor_id', $id)->exists() && ! DB::table('chamados')->where('setor_id', $id)->exists()) {
                DB::table('setores')->where('id', $id)->delete();
            }
        }
    }
};

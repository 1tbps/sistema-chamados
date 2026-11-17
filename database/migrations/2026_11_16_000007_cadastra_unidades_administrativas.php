<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Unidades administrativas oficiais da Subprefeitura (planilha "Unidades
 * Administrativas", 98 unidades). Viram os setores do sistema, na ordem do código.
 * Siglas repetidas na planilha ganharam a coordenadoria: EXP-CPDU (29) e SC-UTI (75).
 * Setores que não estão na lista oficial ficam inativos (os chamados antigos continuam).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('setores', function (Blueprint $table) {
            $table->unsignedSmallInteger('codigo')->nullable()->unique()->after('id');
        });

        $agora = now();
        foreach (self::UNIDADES as [$codigo, $sigla, $nome]) {
            DB::table('setores')->updateOrInsert(
                ['sigla' => $sigla],
                ['codigo' => $codigo, 'nome' => $nome, 'ativo' => true, 'updated_at' => $agora, 'created_at' => $agora],
            );
        }

        DB::table('setores')->whereNull('codigo')->update(['ativo' => false, 'updated_at' => $agora]);
    }

    public function down(): void
    {
        Schema::table('setores', function (Blueprint $table) {
            $table->dropUnique(['codigo']);
            $table->dropColumn('codigo');
        });
    }

    private const UNIDADES = [
            [1, 'G', 'GABINETE DO SUBPREFEITO'],
            [2, 'SSUB', 'SALA DO SUBPREFEITO'],
            [3, 'SSEC', 'SALAS DAS SECRETARIAS'],
            [4, 'NGAE', 'NUCLEO DE GESTAO E ACOES ESTRATEGICAS'],
            [5, 'CG', 'CHEFIA DE GABINETE'],
            [6, 'RECG', 'RECEPCAO DO GABINETE'],
            [7, 'SR', 'SALA DE REUNIAO'],
            [8, 'EXP', 'EXPEDIENTE DO GABINETE'],
            [9, 'AJ', 'ASSESSORIA JURIDICA'],
            [10, 'AT', 'ASSESSORIA TECNICA'],
            [11, 'AC', 'ASSESSORIA DE COMUNICACAO'],
            [12, 'EV', 'EVENTOS'],
            [13, 'PAT', 'PRACA DE ATENDIMENTO'],
            [14, 'CODDEC', 'COORDENADORIA DISTRITAL DE DEFESA CIVIL'],
            [15, 'CULT', 'SUPERVISAO DE CULTURA'],
            [16, 'CC', 'CASA DE CULTURA'],
            [17, 'PL', 'PONTO DE LEITURA'],
            [18, 'SEL', 'SUPERVISAO DE ESPORTES E LAZER'],
            [19, 'SHAB', 'SUPERVISAO DE HABITACAO'],
            [20, 'CTUTSM', 'CONSELHO TUTELAR DE SÃO MIGUEL'],
            [21, 'CTUTJH', 'CONSELHO TUTELAR DO JARDIM HELENA'],
            [22, 'MM', 'MERCADO MUNICIPAL'],
            [23, 'NUQ', 'NUCLEO DE QUALIDADE'],
            [24, 'CIPA', 'CIPA'],
            [25, 'NGTI', 'NUCLEO DE GESTAO E TECNOLOGIA DA INFORMACAO'],
            [26, 'CPDU', 'COORD. DE PLANEJAMENTO E DESENVOLVIMENTO URBANO'],
            [27, 'SC', 'SALA DO COORDENADOR'],
            [28, 'CAD', 'SETOR DE CADASTRO'],
            [29, 'EXP-CPDU', 'EXPEDIENTE'],
            [30, 'UNAI', 'UNIDADE DE AUTOS DE INFRACAO'],
            [31, 'CAE', 'CAMARA DE ANIMACAO ECONOMICA'],
            [32, 'SUSL', 'SUPERVISAO TECNICA DE USO DO SOLO E LICENCIAMENTOS'],
            [33, 'APROV', 'UNIDADE TECNICA DE APROVACAO DE PROJETOS'],
            [34, 'EXPED', 'EXPEDIENTE'],
            [35, 'LIC', 'UNIDADE TECNICA DE LICENCIAMENTOS'],
            [36, 'SFISC', 'SUPERVISAO DE FISCALIZACAO'],
            [37, 'SLP', 'SUPERVISAO DE LIMPEZA PUBLICA'],
            [38, 'CPO', 'COORD. DE PROJETOS E OBRAS'],
            [39, 'STPO', 'SUPERVISAO TECNICA DE PROJETOS E OBRAS'],
            [40, 'STLP', 'SUPERVISAO DE LIMPEZA PUBLICA'],
            [41, 'UV', 'UNIDADE DE VARRICAO'],
            [42, 'UAV', 'UNIDADES DE AREAS VERDES'],
            [43, 'STM', 'SUPERVISAO TECNICA DE MANUTENCAO'],
            [44, 'DLDVP', 'DIVISAO DE LIMPEZA E DRENAGEM EM VIAS PUBLICAS'],
            [45, 'SECOR', 'SETOR DE CORREGOS-GALERIAS E CANAIS'],
            [46, 'SEMAQ', 'SETOR DE MAQUINAS'],
            [47, 'STB', 'SETOR DE TAPA BURACO'],
            [48, 'SGS', 'SETOR DE GUIAS E SARJETAS'],
            [49, 'CAF', 'COORD. DE ADMINISTRACAO E FINANCAS'],
            [50, 'SAS', 'SUPERVISAO DE ADMINISTRACAO E SUPRIMENTOS'],
            [51, 'AD', 'ADMINISTRACAO'],
            [52, 'COM', 'COMPRAS'],
            [53, 'AMOL', 'AMOXARIFADO LEVE'],
            [54, 'AMOP', 'AMOXARIFADO DE PECAS'],
            [55, 'ARMAZ', 'ARMAZENAMENTO'],
            [56, 'UDO', 'UNIDADE DE DEPOSITO E OFICINA'],
            [57, 'REFS', 'REFEITORIO SEDE'],
            [58, 'REFPR', 'REFEITORIO PIRES DO RIO'],
            [59, 'TEL', 'TELEFONIA'],
            [60, 'SEREPR', 'SETOR DE REPROGRAFIA'],
            [61, 'LICIT', 'LICITACAO-REUNIAO'],
            [62, 'AUTPRO', 'SETOR DE AUTUACAO E PROTOCOLO'],
            [63, 'TRAF', 'SEDE'],
            [64, 'ZEXP', 'ZELADORIA EXPEDIENTE'],
            [65, 'ZELIMP', 'ZELADORIA -LIMPEZA'],
            [66, 'ZEPORT', 'ZELADORIA-PORTARIAS-GUARITA'],
            [67, 'ZEMAN', 'ZELADORIA-MANUTENCAO'],
            [68, 'ZALMOX', 'ZELADORIA-ALMOXARIFADO'],
            [69, 'ZETEL', 'ZELADORIA-QUADRO GERAL DE TELEFONIA'],
            [70, 'ZAUD', 'ZELADORIA-AUDITORIO'],
            [71, 'ZDA', 'ZELADORIA-DEPOSITO AUDITORIO'],
            [72, 'ZBB', 'ZELADORIA SALA DE BENS PARA BAIXA'],
            [73, 'SJSV', 'SACOLAO JARDIM SÃO VICENTE'],
            [74, 'UTI', 'UNIDADE DE TRANSPORTES INTERNOS-CHEFIA'],
            [75, 'SC-UTI', 'SUB-CHEFIA'],
            [76, 'SETRAF', 'SETOR DE TRAFEGO'],
            [77, 'FROTA', 'FROTA'],
            [78, 'REF', 'REFEITORIO'],
            [79, 'VEST', 'VESTIARIO'],
            [80, 'ELEVEI', 'SETOR ELETRICA DE VEICULOS'],
            [81, 'FUN', 'FUNILARIA'],
            [82, 'MANUT', 'MANUTENCAO'],
            [83, 'LICENC', 'LICENCIAMENTO'],
            [84, 'VPORT', 'VIGIA PORTARIA'],
            [85, 'TORN', 'TORNEARIA'],
            [86, 'EXPON', 'EXPEDIENTE E PONTO'],
            [87, 'SEPIN', 'SETOR DE PINTURA'],
            [88, 'ABAST', 'SETOR DE ABASTECIMENTO'],
            [89, 'SEBOR', 'SETOR DE BORRACHARIA'],
            [90, 'LUB', 'LUBRIFICACAO'],
            [91, 'FER', 'FERRAMENTARIA'],
            [92, 'PATRI', 'PATRIMONIO'],
            [93, 'SUGESP', 'SUPERVISAO DE GESTAO DE PESSOAS'],
            [94, 'RFP', 'UNIDADE DE REMUNERACAO E FOLHA DE PAGAMENTO'],
            [95, 'DAP', 'UNI TEC DESENV E ACOMPANHAMENTO PROFISSIONAL'],
            [96, 'IMD', 'UNIDADE DE INGRESSO, MOVIMENTACAO E DESLIGAMENTO'],
            [97, 'SF', 'SUPERVISAO DE FINANCAS'],
            [98, 'SS', 'SALA DO SUPERVISOR'],
    ];
};

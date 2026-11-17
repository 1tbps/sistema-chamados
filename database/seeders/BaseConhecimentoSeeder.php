<?php

namespace Database\Seeders;

use App\Models\Artigo;
use App\Models\RespostaPronta;
use App\Models\TipoChamado;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Artigos de exemplo da base de conhecimento e respostas prontas (desenvolvimento).
 * Pode rodar sozinho sem apagar nada: php artisan db:seed --class=BaseConhecimentoSeeder
 * Precisa de pelo menos um administrador cadastrado (autor dos artigos).
 */
class BaseConhecimentoSeeder extends Seeder
{
    public function run(): void
    {
        // Base de conhecimento: artigos públicos que aparecem como sugestão no portal.
        $autor = User::where('perfil', 'administrador')->orderBy('id')->firstOrFail();
        $tipo = fn (string $nome) => TipoChamado::where('nome', $nome)->value('id');
        $artigos = [
            ['Impressora não imprime ou fila travada', 'Impressora', 40,
                "1. Confira se a impressora está ligada e sem luz de erro no painel.\n2. No computador, abra Configurações > Impressoras e cancele os documentos parados na fila.\n3. Desligue a impressora por 30 segundos, ligue de novo e reenvie a impressão."],
            ['Como conectar na impressora do meu andar', 'Impressora', 25,
                "1. Abra Configurações > Impressoras e scanners.\n2. Clique em **Adicionar dispositivo** e escolha a impressora com o nome do seu andar.\n3. Se ela não aparecer, abra um chamado informando o andar."],
            ['Como trocar minha senha da rede', 'Acesso e senha', 30,
                "1. Aperte Ctrl + Alt + Del e escolha **Alterar uma senha**.\n2. Digite a senha atual e a nova duas vezes.\n3. A nova senha precisa ter pelo menos 8 caracteres, com letras e números."],
            ['Internet lenta ou sem conexão', 'Internet e rede', 20,
                "1. Veja se o cabo de rede está bem encaixado no computador e na tomada da parede.\n2. Reinicie o computador.\n3. Se os colegas do lado também estão sem internet, abra um chamado marcando que impede o trabalho."],
            ['Como acessar a pasta compartilhada', 'Computador', 15,
                "1. Abra o Explorador de Arquivos.\n2. Na barra de endereço, digite o caminho da pasta do seu setor.\n3. Se pedir senha, use o mesmo usuário e senha da rede."],
        ];
        foreach ($artigos as [$titulo, $tipoNome, $visualizacoes, $conteudo]) {
            Artigo::firstOrCreate(['slug' => Str::slug($titulo)], [
                'titulo' => $titulo, 'conteudo' => $conteudo, 'visibilidade' => 'publico', 'situacao' => 'publicado',
                'tipo_chamado_id' => $tipo($tipoNome), 'autor_id' => $autor->id, 'publicado_em' => now(),
                'visualizacoes' => $visualizacoes,
            ]);
        }

        // Respostas prontas (as do design da tela de atendimento).
        $respostas = [
            ['Reiniciar e testar', null, "Olá, {nome}! Pode reiniciar o computador e testar novamente? Se o problema continuar, responda aqui que eu sigo com o atendimento.\n\n{tecnico}, da TI"],
            ['Impressora: fila limpa', 'Impressora', "Olá, {nome}! Limpamos a fila de impressão e reiniciamos a impressora. Pode tentar imprimir de novo e me dizer se funcionou?\n\n{tecnico}, da TI"],
            ['Visita técnica', null, "Olá, {nome}! Um técnico vai passar no seu setor ({setor}) hoje para verificar o problema do chamado #{numero}.\n\n{tecnico}, da TI"],
            ['Encerramento', null, "Olá, {nome}! Seu chamado #{numero} foi resolvido e será encerrado. Se o problema voltar, é só responder aqui.\n\n{tecnico}, da TI"],
        ];
        foreach ($respostas as $i => [$titulo, $tipoNome, $corpo]) {
            RespostaPronta::firstOrCreate(['titulo' => $titulo], [
                'corpo' => $corpo, 'tipo_chamado_id' => $tipoNome ? $tipo($tipoNome) : null,
                'criado_por_id' => $autor->id, 'ordem' => $i, 'ativo' => true,
            ]);
        }
    }
}

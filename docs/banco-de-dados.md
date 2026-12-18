# Modelo do banco de dados

Banco **MariaDB 11.4**, criado pelas migrations do Laravel. Este documento é a
referência para escrever as migrations (Fase 2) e as telas de gestão (Fase 3).
Implementado em `database/migrations`, com models em `app/Models` e valores
fixos em `app/Enums`. Baseado nas decisões do plano (login Google, perfis, SLA, tipos de chamado) e nas
telas em `design/telas/`.

Tipos de chamado, prazos do SLA e configurações iniciais são criados pelas
próprias migrations. Dados de exemplo (setores, pessoas e chamados) só para
desenvolvimento: `php artisan migrate:fresh --seed`.

## Convenções

- Nomes de tabelas e colunas em **português**, no plural para tabelas
  (`chamados`, `mensagens`), em `snake_case` e sem acento.
- Ficam com o nome do Laravel as tabelas do próprio framework (`users`,
  `sessions`, `cache`, `jobs`, `notifications`, `password_reset_tokens`) e as
  colunas padrão (`id`, `created_at`, `updated_at`, `remember_token`).
- Chave primária `id` (inteiro grande, auto-incremento). Chave estrangeira
  `<tabela no singular>_id`, por exemplo `chamado_id`, `tipo_chamado_id`.
- Valores fixos (status, prioridade, perfil) são colunas `string` validadas por
  *enums* do PHP (`app/Enums`), não `ENUM` do banco: assim um valor novo não exige
  alterar a tabela.
- Datas e horas em `datetime`, guardadas no fuso `America/Sao_Paulo`.
- Nada que tenha histórico é apagado de verdade: usuários são **desativados**,
  tipos e respostas prontas ficam **inativos**. Chamados nunca são apagados.

## Diagrama

```mermaid
erDiagram
    setores ||--o{ users : "lotação"
    users ||--o{ chamados : "abre (solicitante)"
    users |o--o{ chamados : "atende (atendente)"
    setores ||--o{ chamados : "setor do chamado"
    tipos_chamado ||--o{ chamados : classifica
    tipos_chamado ||--o{ campos_personalizados : "tem campos"
    chamados ||--o{ valores_campos : ""
    campos_personalizados ||--o{ valores_campos : ""
    chamados ||--o{ mensagens : "conversa"
    users ||--o{ mensagens : escreve
    chamados ||--o{ eventos_chamado : "histórico"
    chamados ||--o{ anexos : ""
    mensagens |o--o{ anexos : ""
    chamados |o--o{ chamados : "mesclado em"
    tipos_chamado |o--o{ respostas_prontas : ""
    tipos_chamado |o--o{ artigos : ""
    users ||--o{ artigos : "autor"
    chamados |o--o{ artigos : "virou artigo"
```

## Tabelas

### `setores`
Unidades administrativas oficiais da Subprefeitura (98, da planilha "Unidades
Administrativas"), cadastradas pela migration `cadastra_unidades_administrativas`.
O administrador cadastra, edita e desativa em Configurações › Setores (setor com
pessoas ou chamados não é excluído, só desativado); a pessoa escolhe o seu no primeiro acesso.
Siglas repetidas na planilha ganharam a coordenadoria: `EXP-CPDU` e `SC-UTI`.
Unidades criadas depois da planilha (migration `cadastra_cgl_e_contratos`, sem
código): `CGL` (Coord. de Governo Local) e `CONTR-SAS` (Contratos, dentro da SAS,
que não tem sigla oficial).

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| codigo | smallint, único, nulo | código da unidade na lista oficial |
| nome | string(120) | "COORD. DE ADMINISTRACAO E FINANCAS" |
| sigla | string(20), único | "CAF" — é o que aparece nas listas |
| andar | string(40), nulo | ajuda o técnico a achar o local |
| ativo | boolean | padrão `true` |
| created_at, updated_at | datetime | |

### `users` (pessoas)
Todas as pessoas: funcionários, técnicos, coordenadores e administradores. Quem entra
pelo Google não tem senha no sistema. As contas `tipo_conta = local` entram com
usuário (ou e-mail) e senha: as criadas pela TI em Configurações › Pessoas.

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| nome | string(150) | vem do Google |
| email | string, único | vem do Google; é o que liga a pessoa ao perfil |
| email_aviso | string, nulo | e-mail para avisos, preenchido pela TI em Pessoas e acesso; vazio = usa `email`, se ele recebe mensagens (na conta da rede, `email` costuma ser só o usuário) |
| google_id | string, único, nulo | identificador da conta Google (`sub`) |
| usuario_ad | string, único, nulo | usuário da rede no Active Directory (`userPrincipalName`, ex.: `d692509@rede.sp`) |
| aparece_na_escolha | booleano, padrão verdadeiro | equipe da TI: aparece na lista do portal para o funcionário escolher quem atende |
| ausente | booleano, padrão falso | equipe da TI ausente (férias, folga, curso): some da escolha do técnico |
| ausente_ate | date, nulo | data de volta; depois dela a ausência termina sozinha |
| foto_url | string, nulo | foto do Google; sem foto, mostram-se as iniciais |
| password | string, nulo | hash da senha; só nas contas `local` |
| trocar_senha | boolean | `true` enquanto a senha for a provisória gerada pela TI; obriga a trocar no próximo acesso |
| tipo_conta | string(20) | `corporativa`, `pessoal`, `ad` (rede) ou `local` |
| perfil | string(20) | `funcionario`, `tecnico`, `coordenador`, `administrador` |
| situacao | string(20) | `pendente`, `ativo`, `recusado`, `desativado` |
| setor_id | FK setores, nulo | nulo até o primeiro acesso ser concluído |
| ramal | string(20), nulo | |
| aprovado_por_id | FK users, nulo | quem aprovou o cadastro pessoal |
| aprovado_em | datetime, nulo | |
| motivo_recusa | string, nulo | |
| tema | string(10), nulo | `claro`, `escuro`; nulo = segue o padrão do sistema |
| cor | string(7), nulo | cor da própria tela (uma de Configurações › Aparência); nulo = cor do sistema |
| ultimo_acesso_em | datetime, nulo | |
| remember_token | string, nulo | |
| created_at, updated_at | datetime | |

Regras: conta corporativa entra como `ativo`; Gmail pessoal entra como
`pendente` até um técnico aprovar. Conta `desativado` não entra, mas os chamados
dela continuam no histórico.

### `tipos_chamado`
"Computador", "Impressora", "Internet e rede", "Sistemas", "Acesso e senha", "Outro".

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| nome | string(80) | |
| descricao | string, nulo | dica mostrada no formulário |
| icone | string(40), nulo | nome do ícone |
| ordem | smallint | ordem no formulário |
| ativo | boolean | |
| created_at, updated_at | datetime | |

### `campos_personalizados` (Fase 3)
Campos extras do formulário de abertura, como patrimônio ou andar. Se
`tipo_chamado_id` for nulo, o campo vale para todos os tipos.

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| tipo_chamado_id | FK tipos_chamado, nulo | |
| rotulo | string(100) | texto que a pessoa vê |
| chave | string(60) | nome interno, único por tipo |
| tipo | string(20) | `texto`, `texto_longo`, `numero`, `lista`, `data`, `sim_nao` |
| opcoes | json, nulo | itens quando `tipo = lista` |
| ajuda | string, nulo | texto de apoio abaixo do campo |
| obrigatorio | boolean | |
| ordem | smallint | |
| ativo | boolean | |
| created_at, updated_at | datetime | |

### `chamados`
O centro do sistema.

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| numero | string(12), único | "2026-0157", mostrado como `#2026-0157` |
| ano | smallint | parte do número |
| sequencial | int | parte do número; recomeça a cada ano. Único junto com `ano` |
| assunto | string(200) | |
| descricao | text | primeira mensagem do solicitante |
| tipo_chamado_id | FK tipos_chamado | |
| solicitante_id | FK users | quem precisa do atendimento |
| aberto_por_id | FK users | igual ao solicitante, ou o técnico que abriu por ele |
| setor_id | FK setores | cópia do setor na abertura (a pessoa pode mudar depois) |
| ramal | string(20), nulo | ramal informado na abertura |
| equipamento | string(150), nulo | "Impressora 2º andar · CAF"; vira vínculo com CMDB se essa ideia entrar |
| ip_origem | string(45), nulo | IP de quem abriu pelo portal (só a TI vê; dado pessoal, LGPD) |
| maquina | string, nulo | nome do computador pelo DNS reverso do IP, quando a rede tiver o registro |
| impede_trabalho | string(10) | `nao`, `em_parte`, `sim` |
| prioridade_sugerida | string(10) | calculada da pergunta acima |
| prioridade | string(10) | `baixa`, `normal`, `alta`, `urgente`; o técnico pode alterar |
| status | string(30) | ver abaixo |
| atendente_id | FK users, nulo | nulo = "sem atendente" (botão Assumir) |
| atribuido_em | datetime, nulo | "atendendo desde 09:20" |
| escolhido_pelo_solicitante | booleano, padrão falso | o funcionário escolheu o técnico ao abrir; sem 1ª resposta no prazo, volta para a fila (`chamados:verificar-sla`) |
| origem | string(10) | `portal`, `painel`, `email` |
| primeira_resposta_ate | datetime, nulo | prazo de 1ª resposta (SLA) |
| solucao_ate | datetime, nulo | prazo de solução (SLA); recalculado ao mudar prioridade ou sair de pausa |
| primeira_resposta_em | datetime, nulo | quando a TI respondeu pela 1ª vez |
| sla_pausado_desde | datetime, nulo | preenchido enquanto `aguardando_funcionario` ou `resolvido` (cronômetro parado) |
| sla_pausa_min | int | minutos de atendimento já pausados; somados ao recalcular prazos (`App\Support\Sla`) |
| resolvido_em | datetime, nulo | |
| fechado_em | datetime, nulo | |
| solucao | text, nulo | o que foi feito; alimenta "Atendimentos parecidos" |
| mesclado_em_id | FK chamados, nulo | chamado principal, quando este foi mesclado |
| created_at, updated_at | datetime | `created_at` = "Aberto em" |

**Status:** `aberto` → `em_atendimento` → `aguardando_funcionario` (pausa o SLA)
→ `resolvido` → `fechado`. Um chamado `resolvido` volta a `em_atendimento` se o
funcionário responder dizendo que não resolveu. Mesclar fecha o chamado
secundário com `mesclado_em_id` preenchido.

**Prioridade sugerida:** `sim` → urgente, `em_parte` → alta, `nao` → normal.
`baixa` só pelo técnico (pedidos e melhorias).

**Índices:** `(status, prioridade)`, `atendente_id`, `solicitante_id`,
`solucao_ate`, e índice **FULLTEXT** em `(assunto, descricao, solucao)` para
achar atendimentos parecidos.

**Número:** gerado dentro de uma transação, travando a última linha do ano
(`SELECT ... FOR UPDATE`), para dois chamados simultâneos não ganharem o mesmo número.

### `valores_campos` (Fase 3)
Respostas dos campos personalizados de cada chamado.

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| chamado_id | FK chamados | |
| campo_personalizado_id | FK campos_personalizados | |
| valor | text, nulo | |

Único em `(chamado_id, campo_personalizado_id)`. O rótulo do campo é lido de
`campos_personalizados`, que nunca é apagado, só desativado.

### `mensagens`
A conversa do chamado: respostas (o funcionário vê) e notas internas (só a TI vê).

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| chamado_id | FK chamados | |
| autor_id | FK users | |
| tipo | string(15) | `resposta` ou `nota_interna` |
| corpo | text | |
| origem | string(10) | `portal`, `painel`, `email` |
| created_at, updated_at | datetime | |

Índice em `(chamado_id, created_at)`. Mensagens não são editadas nem apagadas
pela tela; correções viram nova mensagem.

### `eventos_chamado`
Histórico automático, mostrado na linha do tempo ("Chamado atribuído a Carlos
Teixeira · 09:20", "Prioridade alterada de Normal para Alta").

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| chamado_id | FK chamados | |
| usuario_id | FK users, nulo | nulo = ação do sistema (ex.: SLA estourado) |
| acao | string(30) | `aberto`, `assumido`, `transferido`, `prioridade_alterada`, `status_alterado`, `tipo_alterado`, `mesclado`, `reaberto`, `sla_estourado`, `escolhido` (o funcionário escolheu o técnico; `dados.tecnico_id`), `voltou_para_fila` |
| de | string, nulo | valor anterior |
| para | string, nulo | valor novo |
| dados | json, nulo | detalhes extras |
| created_at | datetime | |

### `anexos`

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| chamado_id | FK chamados | |
| mensagem_id | FK mensagens, nulo | nulo = anexado na abertura |
| enviado_por_id | FK users | |
| nome_original | string(255) | "fila-de-impressao.png" |
| caminho | string(255) | caminho no disco (volume `arquivos`), nome aleatório |
| tipo_mime | string(100) | |
| tamanho | int | em bytes |
| created_at | datetime | |

Limites: imagens (PNG, JPG, GIF, WebP) e PDF, até 10 MB cada, até 5 por mensagem. Ficam em
`storage/app/private/anexos/{ano}/{chamado}/` e só abrem pela rota `/anexos/{id}`, que confere
quem pode ver (anexo de nota interna só a TI).

### `respostas_prontas`

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| titulo | string(100) | "Impressora: fila limpa" |
| corpo | text | aceita marcadores como `{nome}` e `{numero}` |
| tipo_chamado_id | FK tipos_chamado, nulo | sugere primeiro as do mesmo tipo |
| criado_por_id | FK users | |
| ordem | smallint | |
| ativo | boolean | |
| created_at, updated_at | datetime | |

### `artigos` (base de conhecimento, Fase 5)

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| titulo | string(200) | |
| slug | string(220), único | endereço do artigo |
| conteudo | longtext | Markdown (passo a passo) |
| palavras_chave | string, nulo | ajudam a sugerir o artigo; entram no FULLTEXT |
| visibilidade | string(10) | `publico` ou `interno` |
| situacao | string(25) | `rascunho`, `aguardando_aprovacao`, `publicado`, `arquivado` |
| tipo_chamado_id | FK tipos_chamado, nulo | |
| autor_id | FK users | |
| aprovado_por_id | FK users, nulo | coordenador que aprovou |
| chamado_origem_id | FK chamados, nulo | quando veio de "Salvar esta solução na base" |
| publicado_em | datetime, nulo | |
| visualizacoes | int | |
| resolveu_sem_chamado | int | vezes em que a pessoa desistiu de abrir chamado após ler |
| created_at, updated_at | datetime | |

Índice **FULLTEXT** em `(titulo, conteudo, palavras_chave)` para sugerir artigos enquanto a pessoa digita.
Fluxo: técnico salva rascunho ou envia para aprovação; coordenador ou administrador publica.

### `prazos_sla`
Uma linha por prioridade, editável no painel administrativo. Minutos contados
**em horário de atendimento** (1 dia útil = 8 horas = 480 min).

| Coluna | Tipo | Valor inicial (urgente / alta / normal / baixa) |
| --- | --- | --- |
| prioridade | string(10), único | |
| primeira_resposta_min | int | 30 / 60 / 240 / 480 |
| solucao_min | int | 120 / 240 / 480 / 1440 |
| updated_at | datetime | |

### `feriados`

| Coluna | Tipo | Observação |
| --- | --- | --- |
| id | bigint | |
| data | date, único | |
| descricao | string(100) | |

### `configuracoes`
Configurações gerais em pares chave/valor, lidas com cache.

| Coluna | Tipo | Observação |
| --- | --- | --- |
| chave | string(80), chave primária | |
| valor | json | |
| updated_at | datetime | |

Chaves previstas: `aparencia.nome`, `aparencia.logo`, `aparencia.cor_principal`,
`aparencia.tema_padrao`, `atendimento.horario` (dias e horas: seg–sex, 9h–17h),
`login.dominios_corporativos` (domínios que entram direto), `contato.ramal_ti`,
`portal.escolher_tecnico` (funcionário escolhe o técnico; padrão ligado).

### `push_inscricoes`
Aparelhos que ativaram as notificações no celular (Web Push), um por navegador.
Expirada no serviço (Apple/Google responde 404/410), a linha é apagada no envio.

| Coluna | Tipo | Observação |
| --- | --- | --- |
| user_id | FK → users | apagada junto com a pessoa (cascade) |
| endpoint | string(500), único | endereço do serviço de push do navegador (`https://`) |
| chave_p256dh | string | chave pública do aparelho |
| chave_auth | string | segredo de autenticação do aparelho |
| aparelho | string, opcional | navegador/sistema, só para identificar |

As chaves VAPID do servidor ficam em `configuracoes`, chave `push.vapid` (a privada criptografada).

### Tabelas do Laravel

- `notifications` — o sininho (aviso de chamado novo, resposta, cadastro pendente).
- `sessions`, `cache`, `jobs`, `password_reset_tokens` — já criadas pelo esqueleto.

## O que fica fora do banco

- **"Fulano também está vendo agora"**: presença momentânea, guardada no cache com
  validade de poucos segundos, não em tabela.
- **Arquivos dos anexos e logo**: no disco (volume `arquivos`); o banco guarda só o caminho.

## Deixado para depois

- **CSAT** (avaliação do atendimento) e **checklist de resolução**: tabela
  `avaliacoes` quando a ideia for aprovada.
- **CMDB / ativos**: tabela `ativos` substituindo a coluna `chamados.equipamento`.
- **Retenção de dados (LGPD)**: rotina de anonimização de quem saiu, a decidir.
- **Testes**: hoje rodam em SQLite em memória; o índice FULLTEXT só existe no
  MariaDB, então a busca de parecidos precisa de alternativa nos testes (ou testes
  rodando contra um MariaDB de teste).

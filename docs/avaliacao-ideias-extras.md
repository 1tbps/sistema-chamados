# Avaliação: ideias extras

Tarefa da Fase 5 ("Avaliar ideias extras"). Para cada ideia: o que é, quanto ajuda, quanto custa
e a recomendação. Esforço em dias de trabalho comparáveis às tarefas já feitas (ex.: anexos ≈ 1).

## Resumo

| Ideia | Ganho | Esforço | Recomendação |
| --- | --- | --- | --- |
| **CSAT** (avaliação do atendimento) | Alto | ~1 dia | **Fazer** logo após o piloto |
| **Inventário de equipamentos (CMDB)** | Alto para a TI | ~3–4 dias | **Fazer em etapas**, começando pela importação da planilha |
| **SLA ao vivo** | Médio | ~0,5 dia | **Fazer** (pequeno, aproveita o que já existe) |
| **Capacidade da equipe** | Médio | ~1–2 dias | **Esperar** 2–3 meses de dados reais |
| Retenção de dados (LGPD) | Obrigatório a médio prazo | ~1 dia | **Decidir a regra** antes da implantação |

## 1. CSAT — avaliação do atendimento

**O que é:** ao encerrar o chamado, a pessoa responde "Como foi o atendimento?" (1 a 5, ou 😞 😐 🙂)
e, se quiser, um comentário. Entra nos relatórios por técnico e no painel.

- **Ganho:** é o único número que mostra a visão de quem foi atendido; os tempos de SLA dizem se
  foi rápido, não se resolveu bem. Ajuda a justificar o trabalho da TI para a chefia.
- **Como:** tabela `avaliacoes` (chamado, nota, comentário, data); pergunta no portal ao clicar
  em "Sim, pode encerrar" e no e-mail de "chamado resolvido" (um clique na nota).
- **Cuidados:** opcional e de um clique só, ou ninguém responde; o técnico vê a média, não a nota
  de cada pessoa (evita constrangimento); nota baixa avisa o coordenador.
- **Recomendação:** fazer logo após o piloto, para já começar a juntar histórico.

## 2. Inventário de equipamentos (CMDB)

**O que é:** cadastro das máquinas (nome, patrimônio, service tag, setor, usuário, IP, sistema
operacional) ligado aos chamados. Hoje o chamado só tem o texto livre "equipamento" e o IP/nome
da máquina descobertos na abertura.

- **Ganho:** ao abrir o chamado, a TI já vê **qual máquina** é (pelo nome descoberto pelo DNS ou
  pelo IP) e o **histórico de chamados daquela máquina** ("é a 4ª vez que essa impressora
  trava"). Ajuda a decidir troca de equipamento.
- **Ponto de partida:** a planilha de computadores da TI já tem essas informações (aba "Lista
  Geral": nome do PC, patrimônio, service tag, setor, IP). Uma importação inicial preencheria o
  inventário de uma vez.
- **Cuidado importante:** a planilha também tem **senhas e chaves de licença**. O sistema
  **não** deve importar nem guardar isso; senhas não pertencem a um sistema de chamados.
- **Etapas sugeridas:**
  1. Tabela `ativos` + importação da planilha (só campos de identificação) + tela de consulta.
  2. Ligar automaticamente o chamado ao ativo pelo nome da máquina/IP; histórico por máquina.
  3. Edição pelo painel (troca de setor, baixa de equipamento).
- **Recomendação:** fazer, em etapas, depois da implantação.

## 3. SLA ao vivo

**O que é:** o prazo e o cronômetro atualizam sozinhos na tela (contagem regressiva, "vence em
12 min"), e o painel avisa quando um chamado está prestes a estourar.

- **Situação atual:** fila e tela do chamado já se atualizam a cada 20–30 s; o estouro gera aviso
  no sininho. Falta a contagem visual entre as atualizações e um aviso **antes** de estourar.
- **Como:** contador em JavaScript a partir do prazo já calculado (sem carga no servidor) e um
  aviso "vence em 30 min" pelo agendador.
- **Recomendação:** fazer; é pequeno.

## 4. Capacidade da equipe

**O que é:** ver quantos chamados cada técnico tem em aberto, sugerir para quem atribuir e
prever se a equipe dá conta (chamados por dia × tempo médio × técnicos).

- **Ganho:** útil quando a equipe cresce ou em picos (início de ano, mudança de sistema).
- **Por que esperar:** previsão sem histórico é chute. Com 2–3 meses de uso real os relatórios
  já mostram o volume por dia e o tempo médio, e aí a conta faz sentido.
- **O que já existe:** relatório de desempenho por técnico e contagem "Meus atendimentos".
- **Recomendação:** reavaliar depois de 2–3 meses de uso.

## 5. Retenção de dados (LGPD)

Não estava na lista, mas precisa de decisão antes da implantação: por quanto tempo guardar
chamados, anexos, IPs e dados de quem saiu da Subprefeitura. Sugestão: anonimizar (trocar nome e
e-mail por "Ex-servidor nº X") 2 anos após a desativação da conta e apagar anexos de chamados
fechados há mais de 2 anos. A regra é decisão do Fernando (e, se for o caso, do encarregado de
dados da prefeitura).

## Decisões para o Fernando

1. Quais ideias entram e em que ordem (sugestão: SLA ao vivo → CSAT → CMDB etapa 1).
2. CMDB: confirmar que a importação usa **só** identificação da máquina, sem senhas/licenças.
3. LGPD: prazo de retenção e anonimização.

As escolhidas viram tarefas em `progresso/dados.json`.

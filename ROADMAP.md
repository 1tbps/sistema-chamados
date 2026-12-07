# Roteiro e progresso

Atualizado em 2026-12-07. **43 de 51 tarefas concluidas (84%).**

> Arquivo gerado por `progresso/gerar.py` a partir de `progresso/dados.json`. Nao edite a mao.

Em andamento agora: Login pelo Active Directory (rede.sp) com StartTLS, junto do login com senha local

## Fase 1 — Planejamento  ·  8/8 (100%)
- [x] Definir escopo e tecnologia (Laravel, MariaDB, Livewire)
- [x] Desenhar as 11 telas no canvas
- [x] Definir login (Google + aprovação da TI)
- [x] Definir perfis e permissões
- [x] Definir SLA, prioridades e horário de atendimento
- [x] Criar repositório privado e documentação
- [x] Levantar tipos de chamado, categorias e campos
- [x] Desenhar o banco de dados (modelo de tabelas)

## Fase 2 — Essencial  ·  11/12 (92%)
- [x] Montar projeto Laravel + container Docker
- [x] Migrations do banco (chamados, usuários, mensagens)
- [x] Autenticação Google + perfis
- [x] Portal: abrir chamado com sugestão da base
- [x] Portal: meus chamados e acompanhamento
- [x] Cadastrar as unidades administrativas oficiais como setores
- [x] Painel da TI: fila e assumir chamado
- [x] Painel da TI: tela do chamado, responder e notas internas
- [x] Respostas prontas
- [x] Atendimentos parecidos e artigos da base na tela do chamado
- [x] Sugerir prioridade pela pergunta 'impede seu trabalho?'
- [ ] Corrigir teste 'campos obrigatórios em português' do portal (mensagem não aparece)

## Fase 3 — Gestão  ·  11/13 (85%)
- [x] Painel administrativo: aparência (nome, logo, cores, tema)
- [x] Tipos de chamado e campos personalizados
- [x] SLA: prazos por prioridade e cronômetro em horário comercial
- [x] Atendentes e permissões (promover técnico, aprovar cadastros)
- [x] Notificações (sininho no sistema + e-mail)
- [x] Alertas no navegador: toast, som e título piscando quando chega aviso novo no sininho
- [ ] Avisos em tempo real: atualizar as telas por evento, sem tempo, com som, notificação e título piscando (docs/tempo-real.md)
- [x] E-mail para avisos: campo no cadastro (TI) e em Meus dados, para quem entra pela rede (o login d…@rede.sp não recebe e-mails)
- [ ] Funcionário escolhe o técnico ao abrir o chamado, com volta à fila sem resposta no prazo e ausência (docs/escolha-do-tecnico.md)
- [x] Mesclar chamados repetidos
- [x] TI abrir chamado em nome de alguém (botão Novo chamado)
- [x] Guardar IP e nome da máquina de quem abre o chamado (só a TI vê)
- [x] Login com usuário e senha (contas criadas pela TI, troca de senha no 1º acesso)

## Fase 4 — Integrações  ·  4/6 (67%)
- [x] Envio de e-mail pela conta da TI (tela de configuração e envio)
- [x] Configurar a conta de e-mail da TI e testar o envio real (Fernando)
- [x] Anexos (upload, tipos e tamanho)
- [x] Avaliar abertura de chamado por e-mail
- [ ] Receber respostas (e chamados) por e-mail — depende das decisões em docs/avaliacao-chamado-por-email.md
- [~] Login pelo Active Directory (rede.sp) com StartTLS, junto do login com senha local

## Fase 5 — Extras  ·  6/6 (100%)
- [x] Dashboard da TI com indicadores
- [x] Relatórios e exportação
- [x] Base de conhecimento (artigos público e interno)
- [x] Avaliar ideias extras (SLA ao vivo, CMDB, capacidade, CSAT)
- [x] Novo chamado: coordenador e administrador escolhem o técnico já na abertura
- [x] Portal: cartão "Meu resumo" com números, chamados por mês e assuntos mais usados

## Fase 6 — Implantação  ·  3/6 (50%)
- [x] Definir hospedagem (Proxmox no início; portável para o site do Fernando)
- [x] Pacote de implantação: produção com HTTPS (Caddy) e modo sem Docker
- [ ] Definir o endereço (domínio) e cadastrar no Google
- [ ] Ativar HTTPS no endereço definitivo
- [x] Backup automático dos dados
- [ ] Piloto com grupo pequeno e treinamento

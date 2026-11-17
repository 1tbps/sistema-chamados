# Sistema de Chamados

Sistema de chamados (help desk) de TI, com portal para quem abre o chamado, painel para a equipe técnica e painel administrativo. Código escrito do zero, com visual totalmente personalizável. Código fechado, em repositório privado.

Autor e proprietário: **Fernando José Ardezzoni** · [1tbps.com.br](https://1tbps.com.br) · fernando@1tbps.com.br. Software proprietário — ver [LICENSE](LICENSE).

**Situação atual:** Fase 2, início da programação. O acompanhamento detalhado está em [ROADMAP.md](ROADMAP.md) e no painel `progresso/index.html`.

## Como rodar no seu computador

Pré-requisitos: Docker (Docker Desktop, ou Colima com o plugin `docker compose`) e Git.

```bash
git clone https://github.com/1tbps/sistema-chamados.git
cd sistema-chamados
cp .env.example .env
docker compose up -d --build
```

A primeira vez demora alguns minutos, porque baixa as imagens e instala as dependências. Depois, abra **http://localhost:8080**, que leva ao login. Um administrador pode conferir o sistema e o banco de dados em **/status**.

Comandos do dia a dia:

| O que fazer | Comando |
| --- | --- |
| Ligar | `docker compose up -d` |
| Atualizar depois de mudanças no código | `docker compose up -d --build` |
| Ver o que está acontecendo (logs) | `docker compose logs -f app` |
| Desligar | `docker compose down` |
| Comando do Laravel | `docker compose exec app php artisan <comando>` |
| Rodar os testes | `docker compose exec app php artisan test` |
| Recriar o banco com dados de exemplo (apaga tudo) | `docker compose exec app php artisan migrate:fresh --seed` |

`docker compose down` desliga sem apagar nada. Os chamados ficam guardados no volume `banco` e os anexos no volume `arquivos`. Só `docker compose down -v` apaga os dados.

Antes de usar fora do seu computador, troque as senhas `DB_PASSWORD` e `DB_ROOT_PASSWORD` no `.env`.

## Documentos do projeto

- [Plano e documentação](https://claude.ai/artifact/MjcxuHvSUxRHEDmJabJKag): decisões, fases passo a passo e registro de alterações. É o documento principal e é atualizado a cada etapa.
- [Telas](https://claude.ai/artifact/BFZC7oH8ZfVLnY175ZhXHR): canvas com as dez telas, navegáveis, em modo claro e escuro.
- [Whiteboard do plano](https://claude.ai/artifact/SztcxhvbdVrQByecaTKYUk): visão geral das fases e das áreas do sistema.

Os links abrem na conta do Claude do dono do projeto.

## O que o sistema faz

- **Portal:** abrir chamado, anexar print, acompanhar e responder. Enquanto a pessoa digita o problema, o sistema sugere uma solução conhecida da base de conhecimento.
- **Painel da TI:** fila de chamados, quem está atendendo o quê, notas internas, respostas prontas, prazos (SLA), atendimentos parecidos já resolvidos, base de conhecimento e relatórios.
- **Painel administrativo:** aparência (nome, logo, cores, tema), campos do formulário, tipos de chamado, prazos, equipe e permissões.

## Decisões tomadas

| Tema | Decisão |
| --- | --- |
| Linguagem e framework | PHP com Laravel (MVC) e Livewire |
| Banco de dados | MariaDB |
| Login | Conta Google. Conta corporativa entra direto; Gmail pessoal depende de aprovação da TI |
| Perfis | Funcionário, técnico, coordenador e administrador |
| Empacotamento | Container Docker, montado a partir deste repositório |
| Visual | Responsivo, com modo claro e modo escuro grafite |
| Origem do código | Escrito do zero, sem copiar o osTicket |
| Hospedagem | Container no Proxmox no início; portável para o site do Fernando (com ou sem Docker). Ver `docs/implantacao.md` |

Em aberto: endereço (domínio) definitivo, paleta do modo claro.

## Fases

1. Planejamento: requisitos, telas e banco de dados (fase atual)
2. Essencial: login, abertura de chamado, fila e respostas
3. Gestão: painel administrativo, permissões, SLA e notificações
4. Integrações: login com Google, e-mail e anexos
5. Extras: dashboard, relatórios e base de conhecimento
6. Implantação: endereço público, HTTPS e backup

## Estrutura do repositório

```
app/, config/, database/, resources/, routes/   Código do sistema (Laravel)
docs/                    Documentação técnica (banco, backup, avaliações de e-mail e de ideias extras)
docker/                  Arquivos do container (entrypoint e ajustes do PHP)
Dockerfile               Receita da imagem da aplicação
docker-compose.yml       Liga a aplicação e o banco de dados juntos
progresso/               Acompanhamento: dados.json, gerador e painel index.html
design/telas/            Imagens das telas aprovadas (claro e escuro)
ROADMAP.md               Checklist das tarefas por fase (gerado)
AGENTS.md                Instruções para o agente de programação
```

## Telas

Imagens geradas a partir do canvas de design, com dados de exemplo. Cada tela existe nos dois modos.

### 1. Portal: abrir chamado

| Claro | Escuro |
| --- | --- |
| ![1. Portal: abrir chamado, modo claro](design/telas/claro/01-portal-abrir-chamado.png) | ![1. Portal: abrir chamado, modo escuro](design/telas/escuro/01-portal-abrir-chamado.png) |

### 2. Painel da TI: visão geral

| Claro | Escuro |
| --- | --- |
| ![2. Painel da TI: visão geral, modo claro](design/telas/claro/02-painel-ti.png) | ![2. Painel da TI: visão geral, modo escuro](design/telas/escuro/02-painel-ti.png) |

### 3. Painel da TI: atendimento do chamado

| Claro | Escuro |
| --- | --- |
| ![3. Painel da TI: atendimento do chamado, modo claro](design/telas/claro/03-atendimento-do-chamado.png) | ![3. Painel da TI: atendimento do chamado, modo escuro](design/telas/escuro/03-atendimento-do-chamado.png) |

### 4. Configurações: aparência

| Claro | Escuro |
| --- | --- |
| ![4. Configurações: aparência, modo claro](design/telas/claro/04-configuracoes-aparencia.png) | ![4. Configurações: aparência, modo escuro](design/telas/escuro/04-configuracoes-aparencia.png) |

### 5. Login

| Claro | Escuro |
| --- | --- |
| ![5. Login, modo claro](design/telas/claro/05-login.png) | ![5. Login, modo escuro](design/telas/escuro/05-login.png) |

### 5b. Login: cadastro aguardando aprovação

| Claro | Escuro |
| --- | --- |
| ![5b. Login: cadastro aguardando aprovação, modo claro](design/telas/claro/05b-login-cadastro-pendente.png) | ![5b. Login: cadastro aguardando aprovação, modo escuro](design/telas/escuro/05b-login-cadastro-pendente.png) |

### 6. Portal: meus chamados

| Claro | Escuro |
| --- | --- |
| ![6. Portal: meus chamados, modo claro](design/telas/claro/06-meus-chamados.png) | ![6. Portal: meus chamados, modo escuro](design/telas/escuro/06-meus-chamados.png) |

### 7. Portal: acompanhar chamado

| Claro | Escuro |
| --- | --- |
| ![7. Portal: acompanhar chamado, modo claro](design/telas/claro/07-acompanhar-chamado.png) | ![7. Portal: acompanhar chamado, modo escuro](design/telas/escuro/07-acompanhar-chamado.png) |

### 8. Painel da TI: fila de chamados

| Claro | Escuro |
| --- | --- |
| ![8. Painel da TI: fila de chamados, modo claro](design/telas/claro/08-fila-de-chamados.png) | ![8. Painel da TI: fila de chamados, modo escuro](design/telas/escuro/08-fila-de-chamados.png) |

### 9. Painel da TI: base de conhecimento

| Claro | Escuro |
| --- | --- |
| ![9. Painel da TI: base de conhecimento, modo claro](design/telas/claro/09-base-de-conhecimento.png) | ![9. Painel da TI: base de conhecimento, modo escuro](design/telas/escuro/09-base-de-conhecimento.png) |

### 10. Painel da TI: relatórios

| Claro | Escuro |
| --- | --- |
| ![10. Painel da TI: relatórios, modo claro](design/telas/claro/10-relatorios.png) | ![10. Painel da TI: relatórios, modo escuro](design/telas/escuro/10-relatorios.png) |

### 11. Sobre: autoria e direitos

| Claro | Escuro |
| --- | --- |
| ![11. Sobre: autoria e direitos, modo claro](design/telas/claro/11-sobre.png) | ![11. Sobre: autoria e direitos, modo escuro](design/telas/escuro/11-sobre.png) |

### 12. Portal sem nenhum chamado

| Claro | Escuro |
| --- | --- |
| ![12. Portal sem nenhum chamado, modo claro](design/telas/claro/12-portal-vazio.png) | ![12. Portal sem nenhum chamado, modo escuro](design/telas/escuro/12-portal-vazio.png) |

### 13. Painel da TI sem nenhum chamado

| Claro | Escuro |
| --- | --- |
| ![13. Painel da TI sem nenhum chamado, modo claro](design/telas/claro/13-painel-ti-vazio.png) | ![13. Painel da TI sem nenhum chamado, modo escuro](design/telas/escuro/13-painel-ti-vazio.png) |


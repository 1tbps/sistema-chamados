# Sistema de Chamados

Sistema de chamados (help desk) para a Subprefeitura de São Miguel Paulista. Tem o mesmo funcionamento do osTicket, com código escrito do zero e visual totalmente personalizável. Código fechado, em repositório privado.

**Situação atual:** Fase 1, planejamento. As telas estão desenhadas e ainda não há código do sistema.

## Documentos do projeto

- [Plano e documentação](https://claude.ai/artifact/MjcxuHvSUxRHEDmJabJKag): decisões, fases passo a passo e registro de alterações. É o documento principal e é atualizado a cada etapa.
- [Telas](https://claude.ai/artifact/BFZC7oH8ZfVLnY175ZhXHR): canvas com as dez telas, navegáveis, em modo claro e escuro.
- [Whiteboard do plano](https://claude.ai/artifact/SztcxhvbdVrQByecaTKYUk): visão geral das fases e das áreas do sistema.

Os links abrem na conta do Claude do dono do projeto.

## O que o sistema faz

- **Portal do funcionário:** abrir chamado, anexar print, acompanhar e responder. Enquanto a pessoa digita o problema, o sistema sugere uma solução conhecida da base de conhecimento.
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

Em aberto: hospedagem e domínio, paleta do modo claro.

## Fases

1. Planejamento: requisitos, telas e banco de dados (fase atual)
2. Essencial: login, abertura de chamado, fila e respostas
3. Gestão: painel administrativo, permissões, SLA e notificações
4. Integrações: login com Google, e-mail e anexos
5. Extras: dashboard, relatórios e base de conhecimento
6. Implantação: endereço público, HTTPS e backup

## Estrutura do repositório

```
design/telas/   Arquivos-fonte das telas desenhadas (cópia do canvas)
```

Os arquivos em `design/telas/` são a cópia de segurança do desenho das telas. Eles dependem do editor do canvas para serem exibidos, então não abrem sozinhos no navegador. Para ver as telas, use o link "Telas" acima.

| Arquivo | Tela |
| --- | --- |
| `Main.dc.html` | 1. Portal do funcionário: abrir chamado |
| `Dashboard.dc.html` | 2. Painel da TI: visão geral |
| `Chamado.dc.html` | 3. Painel da TI: atendimento do chamado |
| `Admin.dc.html` | 4. Painel administrativo: aparência |
| `Login.dc.html` | 5. Login |
| `MeusChamados.dc.html` | 6. Portal do funcionário: meus chamados |
| `Acompanhar.dc.html` | 7. Portal do funcionário: acompanhar chamado |
| `Fila.dc.html` | 8. Painel da TI: fila de chamados |
| `Base.dc.html` | 9. Painel da TI: base de conhecimento |
| `Relatorios.dc.html` | 10. Painel da TI: relatórios |

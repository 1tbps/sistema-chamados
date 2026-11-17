# Avaliação: chamado por e-mail

Tarefa da Fase 4 ("Avaliar abertura de chamado por e-mail"). Conclusão: **dá para fazer**,
começando pelas **respostas por e-mail**, que trazem mais ganho com menos risco. Depende de
algumas decisões do Fernando (no fim do documento).

## O que já existe

- Os avisos ao funcionário saem por e-mail pela conta da TI (Configurações › E-mails). A ideia é
  que saiam como `mpinformatica@smsub.prefeitura.sp.gov.br`, um alias da conta do Fernando.
- O domínio `smsub.prefeitura.sp.gov.br` usa **Google Workspace** (MX `aspmx.l.google.com`).
- Do servidor do sistema, o `imap.gmail.com:993` é acessível (testado de dentro do container).

## Duas funções diferentes

| | O que faz | Ganho | Risco |
| --- | --- | --- | --- |
| **A. Responder por e-mail** | A pessoa responde ao e-mail de aviso ("A TI respondeu o chamado #2026-0157") e o texto vira resposta no chamado | Alto: muita gente responde pelo e-mail em vez de abrir o portal | Baixo: só aceita e-mail que cita um chamado existente e vem de quem pode responder nele |
| **B. Abrir chamado por e-mail** | E-mail novo para mpinformatica@ vira chamado | Médio | Médio: spam, encaminhamentos e e-mails que não são pedidos viram chamado; sem tipo, setor nem "impede o trabalho?" |

**Recomendação:** fazer **A** agora. Para **B**, começar só com pessoas já cadastradas e responder
automaticamente aos demais com "use o portal"; avaliar de novo depois de um tempo de uso.

## Como o sistema receberia os e-mails

| Opção | Como funciona | Prós | Contras |
| --- | --- | --- | --- |
| **1. IMAP com senha de app** (recomendada para começar) | O sistema lê a caixa a cada minuto (serviço `agendador`), só a pasta/marcador dos e-mails enviados para mpinformatica@ | Usa a mesma senha de app do envio; sem mudança no Workspace | Lê a caixa da conta do Fernando (limitado a um marcador); depende de o administrador do Workspace permitir IMAP e senhas de app |
| 2. Gmail API (OAuth) | Autorização pelo Google, sem senha guardada | Mais robusto e auditável; permissão só de leitura | Configuração no Google Cloud e possível aprovação do administrador do Workspace |
| 3. Caixa própria para o sistema | Uma conta só para isso (ex.: chamados@) | Separa do e-mail pessoal | Custa uma licença do Workspace e depende da prefeitura criar |
| 4. Serviço de entrada (Mailgun, SendGrid...) | Muda o MX de um subdomínio para o serviço | Não precisa ler caixa nenhuma | Exige mudar DNS da prefeitura: inviável |

Detalhe técnico: o PHP 8.4 não tem mais a extensão `imap`; usaríamos uma biblioteca em PHP puro
(ex.: `webklex/php-imap`), sem nada a instalar no servidor além do Composer.

Para não misturar com o e-mail pessoal: um **filtro no Gmail** do Fernando ("Para: mpinformatica@"
→ aplicar o marcador "Central de Chamados") e o sistema lê **só esse marcador**.

## Como ligar o e-mail ao chamado certo

1. Os e-mails de aviso passam a ter o número no assunto no formato `[#2026-0157]`, que sobrevive
   ao "Re:" e ao "Enc:". Também vai um cabeçalho `Message-ID`/`References` próprio, para casar
   pelas respostas mesmo se a pessoa apagar o assunto.
2. O remetente precisa ser **quem abriu o chamado ou alguém da TI**. Outro remetente: o e-mail é
   ignorado e a pessoa recebe "use o portal".
3. Proteção contra remetente falso: só aceitar quando o cabeçalho `Authentication-Results` do
   Google trouxer **DKIM/DMARC aprovado** para o domínio do remetente.
4. Tirar do texto o histórico citado ("Em seg., Fulano escreveu:") e a assinatura, com uma
   biblioteca de *reply parsing*; o e-mail original completo fica guardado como anexo `.eml`
   para conferência.
5. Anexos do e-mail entram como anexos da resposta, com as mesmas regras (imagens e PDF até 10 MB).
6. Ignorar respostas automáticas (férias, "fora do escritório": cabeçalho `Auto-Submitted`) para
   não criar laço de e-mails.
7. Chamado **fechado**: a resposta não reabre; a pessoa recebe "este chamado foi encerrado, abra
   um novo pelo portal".

## Cuidados (LGPD e segurança)

- O sistema só lê o marcador combinado e marca como lido o que processou; não guarda os demais.
- A senha de app fica criptografada, como a do envio.
- Tudo que entra por e-mail fica identificado no chamado (origem `email`).

## Decisões para o Fernando

1. **Caixa:** usar a conta fernando@ com o filtro para o marcador (opção 1), ou pedir uma caixa
   própria para o sistema (opção 3)?
2. **IMAP e senhas de app:** o Workspace da SMSUB permite? (Se a opção "Senhas de app" aparecer na
   conta, sim.)
3. **Abrir chamado por e-mail (B):** fazer já, só para pessoas cadastradas, ou deixar para depois e
   fazer só as respostas (A)?

Com essas respostas, a implementação é a tarefa "Receber respostas (e chamados) por e-mail".

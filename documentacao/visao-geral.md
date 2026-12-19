# Visão geral e regras

## O que é

A ideia do portal é que os alunos o usem como **vitrine da pesquisa** que desenvolvem na pós-graduação ou na iniciação científica: cada um
tem um site próprio (`/fulano`), com páginas sobre o projeto, publicações, apresentações e arquivos, e o currículo Lattes montado
automaticamente. A página inicial do portal explica isso e diz quem pode criar uma página.

## Quem pode entrar e criar página

Qualquer aluno da FFLCH com vínculo ativo de:

- **pós-graduação** (mestrado, doutorado ou doutorado direto); ou
- **iniciação científica**: aluno de graduação da FFLCH com projeto de IC ativo na FFLCH, dentro do prazo.

Só entram alunos da própria FFLCH (unidade 8): IC de alunos de outras unidades, externos ou de cursos de extensão
ficam de fora, mesmo com o projeto registrado na FFLCH.

Alunos especiais de pós, pós-doutorandos, alunos de graduação sem IC e demais pessoas não entram. Quem tenta recebe a mensagem
"Você não pode entrar neste portal", explicando que o portal é só para alunos de pós-graduação e de iniciação científica da FFLCH.
Os administradores (`SENHAUNICA_ADMINS`) também entram.

![Mensagem para quem não pode entrar](imagens/acesso-negado.png)

A regra é conferida a cada acesso, não só no login: quem perde o vínculo ou é bloqueado com a sessão aberta perde o acesso na hora.

Ao entrar, o aluno vê no alto da tela o **vínculo atual**: "Doutorado · Antropologia Social, desde 01/03/2025" ou "Iniciação científica".

## A pessoa é o número USP

Todo o controle é pelo número USP (`codpes`), e não pelo vínculo. Por isso:

- um aluno que **termina o mestrado** perde o vínculo e deixa de entrar;
- se depois **ingressa no doutorado**, a sincronização seguinte devolve o acesso, e ele encontra **o mesmo site**, com tudo o que já tinha;
- quem é de pós e de IC ao mesmo tempo aparece como pós.

## Quando o vínculo termina

- O aluno **não entra mais** no portal.
- O site **continua no ar**, mas sai da lista da página inicial e passa para a de **ex-discentes** (`/ex-discentes`). O botão "Páginas de ex-discentes" só aparece na página inicial quando há pelo menos um site nessa lista; sem nenhum, `/ex-discentes` responde 404. Se a pessoa volta com vínculo novo, o site volta para a página inicial. Na página do aluno aparece "Vínculo encerrado em mm/aaaa".
- O admin vê o site em "Sites criados", no filtro **Sem vínculo**, com a data em que o vínculo terminou.

## Lista da página inicial

Aparecem só os discentes **com vínculo ativo** que **entraram e criaram o site**, por ordem alfabética, com busca por nome e índice por inicial. A lista não diz se
o aluno é de pós ou de IC. Para entrar na lista, o site precisa:

- ter endereço e estar no ar (o aluno não o desativou, e o admin também não);
- ter algo para mostrar: ao menos uma página criada, o Lattes ou cursos de extensão.

Quem perdeu o vínculo (concluiu o curso ou a IC) aparece, pelas mesmas regras, na lista **Páginas de ex-discentes** (`/ex-discentes`),
com o mesmo layout. A página inicial só mostra o botão para essa lista quando ela tem alguém.

Acima da lista, três números: discentes de **pós-graduação** e de **iniciação científica** com vínculo ativo, cada um com quantos têm
página, e o total de **páginas publicadas** (separado em pós e IC). Contam só quem tem vínculo ativo: quem conclui o curso ou a IC sai
dos números. "Com página" segue as mesmas regras da lista, então a soma bate com o total dela. A lista de ex-discentes não mostra números.

Os textos da página inicial usam "discentes" em vez de "alunos", para não marcar gênero.

## Páginas automáticas: Lattes e cursos de extensão

O sistema dos docentes tinha páginas automáticas de orientações, disciplinas, extensão e pós-graduação. Para alunos fazem sentido o
**Lattes** e os **cursos de extensão**. Conferimos que o replicado tem o currículo de alunos: em 12/2026, 1.039 dos 2.456 alunos de pós-graduação da FFLCH (42%) tinham
Lattes na `DIM_PESSOA_XMLUSP`. Quem tem Lattes ganha a página automaticamente; quem não tem, não vê a opção.

O Lattes é copiado de todos os alunos com vínculo (e de quem perdeu o vínculo, mas tem site), todas as madrugadas: quem entra pela
primeira vez já encontra a página pronta.

Uma amostra de 12/2026 mostrou que os currículos têm conteúdo: de 60 alunos de pós sorteados, só 1 estava praticamente vazio e 40 tinham
mais de 20 itens de produção (mediana de 44 itens no doutorado e de 10 no mestrado). Na IC, além de só 2,6% terem Lattes no replicado,
os currículos trazem pouco (mediana de 8 itens).

### Cursos de extensão

A página **Cursos de extensão** (`/fulano/cursos-de-extensao`) mostra os cursos de cultura e extensão da FFLCH que o aluno ministrou
(ou coordenou) e os que fez e **concluiu com aprovação**; reprovação, desistência e matrícula em andamento não entram. Tem três blocos:
"Ministrando agora", "Cursos que ministrou" e "Cursos que concluiu". Só aparece para quem tem algum curso, como o Lattes. Entra no
menu dos sites novos e, na mudança de 12/2026, foi acrescentada no fim do menu dos sites que já existiam (sem dados, o item não aparece).
Os dados vêm do `extensao:sync` (ver [replicado.md](replicado.md)).

### O que cada página automática mostra

Como no sistema dos docentes, o aluno escolhe, para cada página automática, **quais blocos aparecem**, **em que ordem** e **quais vêm
fechados** (só o título; o visitante clica para abrir). Fica na aba "Páginas automáticas", botão **Escolher** da coluna "Conteúdo", e no
passo "O que mostrar" do passo a passo. Sem escolha, a página mostra tudo, aberto, na ordem padrão. No Lattes, os números em destaque e
os atalhos não fecham. A escolha fica em `sites.secoes_prontas`; os blocos de cada página estão em `PaginasProntas::SECOES`.

## Cota de disco

Cada aluno pode enviar até **200 MB**, somando imagens (inclusive a foto) e arquivos. O valor é configurável em `DISCENTES_COTA_MB`.
Na aba "Arquivos" o aluno vê o tamanho de cada item, a soma e uma barra com o espaço usado. Um envio que passaria do limite é recusado
com uma mensagem que diz quanto foi usado. Os limites por arquivo continuam: imagens até 10 MB e documentos até 50 MB.

O admin vê o consumo total de disco e o de cada site.

## Moderação

O admin pode, sempre informando um motivo:

- **desativar um site** (por exemplo, conteúdo sem relação com a universidade ou com a pesquisa acadêmica): o site sai do ar e da página
  inicial, e as imagens e os arquivos deixam de abrir para o público. Nada é apagado. O aluno ainda entra, vê o motivo e pode corrigir o
  conteúdo; só o admin reativa;
- **bloquear um aluno**: ele não entra mais, mesmo com vínculo, e o site sai do ar, inclusive imagens e arquivos. Nada é apagado.

Nos dois casos, e ao desfazer, o aluno recebe um **e-mail** com o motivo. A sincronização diária não desfaz um bloqueio.

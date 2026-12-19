# Administração

Os admins são os números USP de `SENHAUNICA_ADMINS` (ou quem for promovido na tela de usuários da senha única). No menu, o item
**Administração** reúne as telas abaixo. Todas têm busca na própria página.

## Alunos que podem criar sites (`/admin/alunos`)

Alunos de pós-graduação e de iniciação científica da FFLCH com vínculo ativo, copiados do replicado todas as madrugadas. Mostra **número USP,
nome, e-mail, categoria (pós ou IC), nível e programa** (pós) ou **curso de graduação, habilitação e título do projeto** (IC, ex.: "Letras ·
Bacharelado - Habilitação: Português e Grego (matutino) · Projeto: ..."), **data de início do vínculo**, se o aluno tem
**currículo Lattes** no replicado (com link e data da última atualização), **cursos de cultura e extensão** (coluna "Extensão": quantos
ministrou e quantos concluiu com aprovação) e se já tem site. Um resumo mostra quantos têm Lattes, no total e em cada categoria, e quantos
ministraram e concluíram cursos de extensão.

- Filtros: todos, só pós-graduação, só iniciação científica, **só com Lattes**, **Ministraram extensão** e **Concluíram extensão**
  (combinam entre si; clicar de novo num filtro marcado o desliga).
- **Baixar planilha**: CSV (separado por ponto e vírgula, abre no Excel) com a lista filtrada, incluindo curso e habilitação da IC e o
  número de cursos de extensão ministrados e concluídos.
- A busca também procura no curso e na habilitação.
- Botões **Logar como** (entra como o aluno, para ver e ajudar a configurar a página) e **Bloquear** em cada aluno.

## Sites criados (`/admin/sites`)

Todos os sites de alunos, com ou sem vínculo, do alterado mais recentemente ao mais antigo: páginas, espaço em disco e situação da
moderação. Em cada site aparece se o dono **ainda tem vínculo** (com o vínculo atual, ex.: "Com vínculo: Doutorado · Antropologia Social,
desde 01/03/2025") ou **quando perdeu o vínculo**. Em cada linha: **Logar como** (para ver o que o aluno vê), **Desativar site**,
**Bloquear aluno** e **Apagar site**.

Filtros: **Todos**, **Com vínculo** e **Sem vínculo**. Em "Sem vínculo" ficam os alunos que criaram site e já perderam o vínculo, de quem
perdeu há menos tempo para o mais antigo, com o último vínculo, a data de início e **a data em que perderam o vínculo**. Os sites
continuam no ar; os alunos não entram mais. Se o aluno voltar com outro vínculo, ele sai desse filtro sozinho. (O endereço antigo
`/admin/sem-vinculo` leva a esse filtro.)

### Apagar site

Abre uma tela de confirmação com o dono, se ele **ainda tem vínculo de pós ou IC ou quando o perdeu**, e tudo o que será apagado: páginas
(com versões e menu), imagens, arquivos, o espaço que ocupam e o endereço. Para confirmar, digite o número USP do aluno.

- É **definitivo**: apaga o site do banco e as imagens e os arquivos do disco. O endereço fica livre.
- Ficam o cadastro do aluno e o Lattes.
- Se o aluno ainda tem vínculo e entrar de novo, começa um site novo, vazio. Para impedir isso, bloqueie o aluno.
- Não envia e-mail. Para só tirar o site do ar, guardando o conteúdo, use **Desativar site**.

![Sites criados](imagens/admin-sites.png)

## Uso de disco (`/admin/disco`)

O **total** usado por todos os sites, o número de arquivos e, para cada site, imagens, arquivos, total e a porcentagem da cota. Destaca
quem passou de 90%.

![Uso de disco](imagens/admin-disco.png)

## Sites desativados e bloqueios (`/admin/moderacao`)

Lista os alunos bloqueados e os sites desativados, com data e motivo, e os botões para desfazer.

![Moderação](imagens/admin-moderacao.png)

- **Desativar site**: abre um formulário que pede o motivo. O site sai do ar e da página inicial; imagens e arquivos deixam de abrir para o
  público (o próprio aluno e os admins ainda os veem). O conteúdo fica guardado. O aluno entra, vê o aviso com o motivo e pode corrigir.
- **Bloquear aluno**: pede o motivo. O aluno não entra mais, mesmo com vínculo, e o site sai do ar com imagens e arquivos.
- **Reativar** / **Desbloquear**: desfaz.

A cada uma dessas ações o aluno recebe um e-mail (para o e-mail copiado do replicado, preferindo o `@usp.br`) com o motivo. Se o aluno não
tem e-mail, ou o envio falha, a ação vale mesmo assim e a mensagem na tela avisa que o e-mail não foi enviado.

## Logar como

Na página inicial, em "Alunos que podem criar sites" e em "Sites criados", o botão **Logar como** entra como o aluno (recurso `loginas` da senha única). Para voltar, use o
botão de retorno no menu. `SENHAUNICA_DISABLE_LOGINAS=1` desliga o recurso.

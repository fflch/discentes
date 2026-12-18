# Administração

Os admins são os números USP de `SENHAUNICA_ADMINS` (ou quem for promovido na tela de usuários da senha única). No menu, o item
**Administração** reúne as telas abaixo. Todas têm busca na própria página.

## Alunos que podem criar sites (`/admin/alunos`)

Alunos de pós-graduação e de iniciação científica com vínculo ativo, copiados do replicado todas as madrugadas. Mostra **número USP,
nome, e-mail, categoria (pós ou IC), nível e programa (ou título do projeto de IC), data de início do vínculo**, se o aluno tem
**currículo Lattes** no replicado (com link e data da última atualização) e se já tem site. Um resumo mostra quantos têm Lattes, no
total e em cada categoria.

- Filtros: todos, só pós-graduação, só iniciação científica, e **só com Lattes** (combina com os outros).
- **Baixar planilha**: CSV (separado por ponto e vírgula, abre no Excel) com a lista filtrada.
- Botões **Logar como** (entra como o aluno, para ver e ajudar a configurar a página) e **Bloquear** em cada aluno.

## Sites criados (`/admin/sites`)

Todos os sites de alunos, com ou sem vínculo, do alterado mais recentemente ao mais antigo: páginas, espaço em disco, situação do vínculo
e da moderação. Em cada linha: **Logar como** (para ver o que o aluno vê), **Desativar site** e **Bloquear aluno**.

![Sites criados](imagens/admin-sites.png)

## Sites de quem perdeu o vínculo (`/admin/sem-vinculo`)

Os alunos que criaram site e já perderam o vínculo, com o último vínculo, a data de início e **a data em que perderam o vínculo**. Os sites
continuam no ar; os alunos não entram mais. Se o aluno voltar com outro vínculo, ele sai desta lista sozinho.

![Sites de quem perdeu o vínculo](imagens/admin-sem-vinculo.png)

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

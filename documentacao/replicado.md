# Dados do replicado

As páginas não consultam o replicado: dois comandos copiam os dados para o banco local de madrugada. O replicado é só de leitura:
o sistema faz apenas `SELECT`. As tabelas foram conferidas na documentação do replicado da unidade (`RWReplicUnidade`) e na base
da FFLCH em 12/2026.

## `alunos:sync` (03:00)

Código: `App\Services\ReplicadoAlunos` e `App\Console\Commands\SyncAlunos`.

### Pós-graduação

```sql
SELECT l.codpes, l.nompes, l.codema, l.dtainivin, v.nivpgm, n.nomare
FROM LOCALIZAPESSOA l
JOIN VINCULOPESSOAUSP v ON v.codpes = l.codpes AND v.tipvin = l.tipvin AND v.numseqpes = l.numseqpes
LEFT JOIN NOMEAREA n ON n.codare = v.codare AND n.dtafimare IS NULL
WHERE l.codundclg = :unidade AND l.sitatl = 'A' AND l.tipvin = 'ALUNOPOS'
```

- `tipvin = 'ALUNOPOS'`: aluno regular de pós. Ficam de fora `ALUNOPOSESP` (aluno especial) e `ALUNOPD` (pós-doutorando).
- `nivpgm`: `ME` (mestrado), `DO` (doutorado), `DD` (doutorado direto).
- `NOMEAREA.nomare`: nome atual da área de concentração.
- Data de início do vínculo: `LOCALIZAPESSOA.dtainivin`.

### Iniciação científica

```sql
SELECT j.codpesalu, p.nompesttd, j.titprj, j.dtainiprj, c.nomcur, h.nomhab, h.perhab
FROM ICTPROJETO j
JOIN PESSOA p ON p.codpes = j.codpesalu
JOIN LOCALIZAPESSOA l ON l.codpes = j.codpesalu
    AND l.codundclg = :unidade AND l.sitatl = 'A' AND l.tipvin = 'ALUNOGR'
JOIN VINCULOPESSOAUSP v ON v.codpes = l.codpes AND v.tipvin = l.tipvin AND v.numseqpes = l.numseqpes
LEFT JOIN CURSOGR c ON c.codcur = v.codcurgrd
LEFT JOIN HABILITACAOGR h ON h.codcur = v.codcurgrd AND h.codhab = v.codhab
WHERE j.codundprj = :unidade AND j.staprj = 'Ativo' AND j.dtacanprj IS NULL
  AND j.dtainiprj <= hoje AND j.dtafimprj >= hoje
```

- O curso e a habilitação vêm do vínculo `ALUNOGR` (`VINCULOPESSOAUSP.codcurgrd` e `codhab`, nomes em `CURSOGR.nomcur` e
  `HABILITACAOGR.nomhab`, com o período de `HABILITACAOGR.perhab`) e aparecem na lista do admin.
- Só alunos de graduação da própria unidade: dos 550 alunos com IC ativa na FFLCH em 12/2026, 23 não eram alunos da FFLCH
  (externos, alunos de outras unidades, de cursos de extensão) e ficaram de fora.

- Vale o nome social (`nompesttd`).
- Com mais de um projeto ativo, fica a data de início do mais antigo e o título do mais recente.

### E-mail

`EMAILPESSOA`, preferindo o `@usp.br`, depois o marcado como USP (`stausp`) e o principal (`stamtr`). Sem nenhum, o `codema` da
`LOCALIZAPESSOA`. O endereço do site (`/fulano`) vem do e-mail `@usp.br`; quem não tem precisa escolher um link.

### Lattes

`DIM_PESSOA_XMLUSP` (só `codpes`, `idfpescpq` e `dtaultalt`, sem baixar o currículo), para todos os alunos: é o que o admin vê na lista.
Grava `alunos.id_lattes` e `alunos.lattes_atualizado_em`. Se a consulta não devolver nenhum, fica o que já estava gravado.

### Regras da gravação

- Quem é de pós e de IC fica como pós.
- Quem estava com vínculo e não veio na consulta recebe `vinculo_perdido_em` (não é apagado).
- Quem volta a aparecer tem `vinculo_perdido_em` zerado: o acesso volta, com o mesmo site.
- Se a consulta de pós **ou** a de IC vier vazia, nada é alterado (o replicado pode ter falhado).
- O bloqueio feito pelo admin não é mexido pela sincronização.

Números em 12/2026: 2.456 alunos de pós-graduação e 524 de iniciação científica (527 alunos de graduação da FFLCH com IC ativa, 3 deles
também na pós; outros 23 com projeto na FFLCH, mas de outras unidades ou externos, ficaram de fora).
A sincronização levou cerca de 3 minutos.

## `lattes:sync` (04:00)

Código: `App\Services\ReplicadoLattes`, `App\Console\Commands\SyncLattes` e `App\Support\Lattes*` (os mesmos do sistema dos docentes).

- Lê `DIM_PESSOA_XMLUSP` (currículo compactado) de **todos os alunos com vínculo** que têm Lattes (a data da última alteração já veio do
  `alunos:sync`, sem nova consulta) e de **quem perdeu o vínculo mas tem site** (aí a data é consultada aqui). Assim, quem entra pela
  primeira vez já encontra a página do Lattes pronta.
- A primeira carga baixa cerca de mil currículos e leva alguns minutos; se for interrompida, a próxima execução continua de onde parou.
- Só baixa os currículos que mudaram (`dtaultalt`). `php artisan lattes:sync --todos` baixa todos de novo.
- Ao mudar o que é extraído, aumente `LattesXml::VERSAO`: o sync seguinte baixa todos de novo.

Em 12/2026, 1.039 dos 2.456 alunos de pós da FFLCH (42%) tinham Lattes no replicado.

## `extensao:sync` (04:30)

Código: `App\Services\ReplicadoExtensao`, `App\Console\Commands\SyncExtensao` e `App\Models\Extensao` (tabela `extensoes`).
Os mesmos alunos do `lattes:sync`: todos com vínculo e quem perdeu o vínculo mas tem site. O replicado da unidade só traz os cursos da FFLCH.

- **Ministrados** (a mesma regra do sistema dos docentes): edições oferecidas (`EDICAOCURSOCEU.staedi` em `APR`, `HMG`, `PCE`, `PCA`,
  `PCD`, `PCR`, `INV`; ficam de fora as solicitadas, reprovadas e canceladas) que já começaram, em que o aluno é ministrante
  (`OFERECIMENTOATIVIDADECEU` + `MINISTRANTECEU`) ou coordena (`RESPONSAVELEDICAOCEU`, papéis 1 e 2). As que ainda não terminaram
  (`EDICAOCURSOOFECEU.dtafimofeedi`), aprovadas ou homologadas, vão para "Ministrando agora"; as outras, para "Cursos que ministrou".
  Uma consulta só, da unidade inteira (cerca de 10 mil linhas, 5 s), separada aqui por aluno.
- **Concluídos**: matrículas encerradas com aprovação (`MATRICULACURSOCEU.stamtrcurceu = 'ENC'` e `rstmtrcur = 'APR'`). Reprovados
  (`REP`), desistentes (`DES`), transferidos (`TRF`), pendentes (`PEN`), cursos cancelados (`CAN`) e ouvintes (`OUV`) ficam de fora,
  assim como as matrículas em andamento. As datas são as do certificado (`dtainiprj`/`dtafimprj`) ou, sem elas, as do oferecimento.
  A consulta com os nomes dos cursos é lenta por pessoa: antes ela pega quem tem alguma aprovação (`SELECT DISTINCT codpes`, 3 s)
  e só busca os detalhes desses alunos, em lotes de 100.
- Cada aluno com algum curso ganha uma linha em `extensoes` (listas em JSON e os totais `total_ministrados` e `total_concluidos`,
  usados no filtro do admin). Quem não tem mais nenhum perde a linha.
- Se a consulta de ministrantes ou a de aprovados vier vazia (o replicado pode ter falhado), nada é alterado.

Em 12/2026, dos 2.456 alunos de pós da FFLCH, 416 tinham ministrado curso de extensão e 1.067 tinham concluído algum com aprovação.
As consultas levaram cerca de 20 segundos.

## Páginas automáticas que ficaram de fora

Orientações, disciplinas e pós-graduação (credenciamento de orientador) são de docentes. As consultas (`ReplicadoAtividades`) e as
páginas foram removidas; a de cursos de extensão voltou em 12/2026, com as regras de aluno descritas acima.

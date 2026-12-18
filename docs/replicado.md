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
SELECT j.codpesalu, p.nompesttd, j.titprj, j.dtainiprj
FROM ICTPROJETO j JOIN PESSOA p ON p.codpes = j.codpesalu
WHERE j.codundprj = :unidade AND j.staprj = 'Ativo' AND j.dtacanprj IS NULL
  AND j.dtainiprj <= hoje AND j.dtafimprj >= hoje
```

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

Números na primeira execução (12/2026): 2.456 alunos de pós-graduação e 547 de iniciação científica (550 com IC ativa, 3 deles também na pós).
A sincronização levou cerca de 3 minutos.

## `lattes:sync` (04:00)

Código: `App\Services\ReplicadoLattes`, `App\Console\Commands\SyncLattes` e `App\Support\Lattes*` (os mesmos do sistema dos docentes).

- Lê `DIM_PESSOA_XMLUSP` (currículo compactado), só dos alunos que **já têm site**: é pouca gente perto de todos os alunos, e o Lattes só aparece no site.
- Só baixa os currículos que mudaram (`dtaultalt`). `php artisan lattes:sync --todos` baixa todos de novo.
- Ao mudar o que é extraído, aumente `LattesXml::VERSAO`: o sync seguinte baixa todos de novo.

Em 12/2026, 1.039 dos 2.456 alunos de pós da FFLCH (42%) tinham Lattes no replicado.

## Páginas automáticas que ficaram de fora

Orientações, disciplinas, cursos de extensão e pós-graduação (credenciamento de orientador) são de docentes. As consultas
(`ReplicadoAtividades`) e as páginas foram removidas. A estrutura de páginas automáticas (`App\Support\PaginasProntas`) continua, para
acrescentar outras no futuro.

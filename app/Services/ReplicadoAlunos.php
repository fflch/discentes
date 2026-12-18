<?php

namespace App\Services;

use RuntimeException;
use Uspdev\Replicado\DB;
use Uspdev\Replicado\Replicado;

/**
 * Consultas ao replicado usadas pelo alunos:sync. Só leitura: apenas SELECT.
 *
 * - Pós-graduação: vínculo ALUNOPOS ativo na unidade (LOCALIZAPESSOA), com nível e área de VINCULOPESSOAUSP/NOMEAREA.
 *   Alunos especiais (ALUNOPOSESP) e pós-doutorandos (ALUNOPD) ficam de fora.
 * - Iniciação científica: projeto ativo da unidade (ICTPROJETO), não cancelado e dentro do prazo, de aluno de graduação
 *   da própria unidade (ALUNOGR ativo em LOCALIZAPESSOA). Externos e alunos de outras unidades ficam de fora.
 *   Curso e habilitação de graduação vêm do vínculo ALUNOGR (VINCULOPESSOAUSP.codcurgrd/codhab, CURSOGR, HABILITACAOGR).
 */
class ReplicadoAlunos
{
    protected function conectar(): void
    {
        $config = array_filter(config('replicado'), fn ($v) => $v !== null && $v !== '');
        foreach (['host', 'port', 'database', 'username', 'password'] as $chave) {
            if (empty($config[$chave])) {
                throw new RuntimeException('Replicado não configurado: preencha REPLICADO_'.strtoupper($chave).' no .env');
            }
        }
        Replicado::setConfig($config);
    }

    /** Alunos de pós-graduação com vínculo ativo na unidade */
    public function pos(): array
    {
        $this->conectar();
        $unidade = (int) config('replicado.codundclg');

        return DB::fetchAll("SELECT l.codpes, l.nompes, l.codema, convert(varchar(10), l.dtainivin, 23) AS inicio,
                v.nivpgm, n.nomare
            FROM LOCALIZAPESSOA l
            JOIN VINCULOPESSOAUSP v ON v.codpes = l.codpes AND v.tipvin = l.tipvin AND v.numseqpes = l.numseqpes
            LEFT JOIN NOMEAREA n ON n.codare = v.codare AND n.dtafimare IS NULL
            WHERE l.codundclg = {$unidade} AND l.sitatl = 'A' AND l.tipvin = 'ALUNOPOS'");
    }

    /** Alunos de graduação da unidade com projeto de iniciação científica ativo nela: um por projeto (o mesmo aluno pode ter mais de um) */
    public function ic(): array
    {
        $this->conectar();
        $unidade = (int) config('replicado.codundclg');
        $hoje = now()->format('Ymd');

        return DB::fetchAll("SELECT j.codpesalu AS codpes, p.nompesttd AS nompes, j.titprj,
                convert(varchar(10), j.dtainiprj, 23) AS inicio, c.nomcur, h.nomhab, h.perhab
            FROM ICTPROJETO j
            JOIN PESSOA p ON p.codpes = j.codpesalu
            JOIN LOCALIZAPESSOA l ON l.codpes = j.codpesalu
                AND l.codundclg = {$unidade} AND l.sitatl = 'A' AND l.tipvin = 'ALUNOGR'
            JOIN VINCULOPESSOAUSP v ON v.codpes = l.codpes AND v.tipvin = l.tipvin AND v.numseqpes = l.numseqpes
            LEFT JOIN CURSOGR c ON c.codcur = v.codcurgrd
            LEFT JOIN HABILITACAOGR h ON h.codcur = v.codcurgrd AND h.codhab = v.codhab
            WHERE j.codundprj = {$unidade} AND j.staprj = 'Ativo' AND j.dtacanprj IS NULL
              AND j.dtainiprj <= '{$hoje}' AND j.dtafimprj >= '{$hoje}'");
    }

    /**
     * E-mail @usp.br de cada pessoa: [codpes => email]. LOCALIZAPESSOA.codema traz o e-mail
     * principal, que muitas vezes não é da USP; em EMAILPESSOA estão todos.
     */
    public function emailsUsp(array $codpes): array
    {
        return $this->emails($codpes, true);
    }

    /** Qualquer e-mail, preferindo o @usp.br e o principal: [codpes => email] */
    public function emails(array $codpes, bool $soUsp = false): array
    {
        $this->conectar();
        $emails = [];
        $filtro = $soUsp ? "codema LIKE '%@usp.br' AND" : '';
        foreach (array_chunk(array_map('intval', $codpes), 500) as $lote) {
            $linhas = DB::fetchAll("SELECT codpes, codema FROM EMAILPESSOA
                WHERE {$filtro} codpes IN (".implode(',', $lote).")
                ORDER BY codpes,
                    CASE WHEN codema LIKE '%@usp.br' THEN 0 ELSE 1 END,
                    CASE WHEN stausp = 'S' THEN 0 ELSE 1 END,
                    CASE WHEN stamtr = 'S' THEN 0 ELSE 1 END,
                    codema");
            foreach ($linhas as $l) {
                $emails[(int) $l['codpes']] ??= strtolower(trim($l['codema']));
            }
        }

        return $emails;
    }

    /** Quem tem Lattes no replicado (DIM_PESSOA_XMLUSP): [codpes => ['id' => ..., 'data' => 'AAAA-MM-DD' ou null]] */
    public function datas(array $codpes): array
    {
        $this->conectar();
        $datas = [];
        // lotes pequenos: filtrar por imgarqxml ou pedir centenas de pessoas de uma vez leva minutos no Sybase
        foreach (array_chunk(array_map('intval', $codpes), 50) as $lote) {
            $linhas = DB::fetchAll('SELECT codpes, idfpescpq, convert(varchar(10), dtaultalt, 23) AS data
                FROM DIM_PESSOA_XMLUSP WHERE codpes IN ('.implode(',', $lote).')');
            foreach ($linhas as $l) {
                $datas[(int) $l['codpes']] = ['id' => $l['idfpescpq'], 'data' => $l['data']];
            }
        }

        return $datas;
    }
}

<?php

namespace App\Services;

use RuntimeException;
use Uspdev\Replicado\DB;

/**
 * Cursos de cultura e extensão (Apolo) dos alunos, usados pelo extensao:sync. Só leitura: apenas SELECT.
 * O replicado da unidade só traz os cursos oferecidos por ela.
 *
 * - Ministrados: edições oferecidas (não as solicitadas, reprovadas ou canceladas) em que a pessoa é ministrante
 *   (MINISTRANTECEU) ou coordena (RESPONSAVELEDICAOCEU, papéis 1 e 2), como no sistema dos docentes.
 * - Concluídos: matrículas encerradas com aprovação (MATRICULACURSOCEU: stamtrcurceu = 'ENC' e rstmtrcur = 'APR').
 *   Reprovados, desistentes, transferidos, pendentes, ouvintes e cursos cancelados ficam de fora.
 *
 * Datas são comparadas em 'AAAAMMDD', formato que o Sybase entende em qualquer configuração.
 */
class ReplicadoExtensao extends ReplicadoAlunos
{
    /** Situações da edição que querem dizer que ela foi oferecida (EDICAOCURSOCEU.staedi) */
    const OFERECIDAS = ['APR', 'HMG', 'PCE', 'PCA', 'PCD', 'PCR', 'INV'];

    /** Situações de edição aprovada que ainda pode estar em andamento */
    const EM_ANDAMENTO = ['APR', 'HMG'];

    /**
     * Edições que cada pessoa ministra ou ministrou: [codpes => ['ministrando' => [...], 'ministrados' => [...]]].
     * Ministrando: começou e ainda não terminou. As que ainda não começaram ficam de fora.
     */
    public function ministrados(array $codpes): array
    {
        $this->conectar();
        $hoje = now()->format('Ymd');
        $situacoes = "'".implode("', '", self::OFERECIDAS)."'";
        $campos = 'c.codcurceu, e.codedicurceu, ec.staedi, c.nomcurceu AS nome, m.dscmdlceu AS modalidade, c.fmtcurceu AS formato,
            convert(varchar(10), e.dtainiofeedi, 23) AS inicio, convert(varchar(10), e.dtafimofeedi, 23) AS fim';
        $edicoes = 'FROM EDICAOCURSOOFECEU e
            JOIN EDICAOCURSOCEU ec ON ec.codund = e.codund AND ec.codcurceu = e.codcurceu AND ec.codedicurceu = e.codedicurceu
            JOIN CURSOCEU c ON c.codund = e.codund AND c.codcurceu = e.codcurceu
            LEFT JOIN MODALIDCURSOCEU m ON m.codmdlceu = c.codmdlceu';
        $mesmaEdicao = 'x.codund = e.codund AND x.codcurceu = e.codcurceu AND x.codedicurceu = e.codedicurceu AND x.numseqofeedi = e.numseqofeedi';
        $condicao = "ec.staedi IN ({$situacoes}) AND e.dtainiofeedi <= '{$hoje}'";

        // poucos milhares de linhas na unidade inteira: lê tudo de uma vez e separa aqui os alunos pedidos
        // codofeatvceu é o cod_oferecimentoatv da página da atividade no Apolo (link na página do aluno e na lista por curso)
        $ministrantes = DB::fetchAll("SELECT DISTINCT n.codpes, {$campos}, x.codofeatvceu, 'Ministrante' AS papel
            {$edicoes} JOIN OFERECIMENTOATIVIDADECEU x ON {$mesmaEdicao}
            JOIN MINISTRANTECEU n ON n.codofeatvceu = x.codofeatvceu WHERE {$condicao}");
        if (! $ministrantes) {
            throw new RuntimeException('O replicado não retornou nenhum ministrante de curso de extensão: consulta incompleta.');
        }
        $primeiraAtividade = '(SELECT min(o.codofeatvceu) FROM OFERECIMENTOATIVIDADECEU o WHERE '.str_replace('x.', 'o.', $mesmaEdicao).') AS codofeatvceu';
        $coordenacao = DB::fetchAll("SELECT DISTINCT x.codpes, {$campos}, {$primeiraAtividade}, CASE WHEN x.codpaprsp = 1 THEN 'Coordenação' ELSE 'Vice-coordenação' END AS papel
            {$edicoes} JOIN RESPONSAVELEDICAOCEU x ON {$mesmaEdicao} WHERE {$condicao} AND x.codpaprsp IN (1, 2)");

        $pedidos = array_flip(array_map('intval', $codpes));
        $cursos = [];
        foreach (array_merge($ministrantes, $coordenacao) as $l) {
            if (! isset($pedidos[(int) $l['codpes']])) {
                continue;
            }
            $chave = $l['codpes'].'-'.$l['codcurceu'].'-'.$l['codedicurceu'];
            $cursos[$chave] ??= $l + ['papeis' => []];
            $cursos[$chave]['papeis'][] = $l['papel'];
            // uma edição com mais de um oferecimento vai do primeiro início ao último fim
            $cursos[$chave]['inicio'] = min($cursos[$chave]['inicio'], $l['inicio']);
            $cursos[$chave]['fim'] = max($cursos[$chave]['fim'], $l['fim']);
            // mais de um oferecimento: o link vai para o de menor código
            $cursos[$chave]['codofeatvceu'] = min(array_filter([$cursos[$chave]['codofeatvceu'] ?? null, $l['codofeatvceu'] ?? null]) ?: [null]);
        }

        $hojeIso = now()->toDateString();
        $saida = [];
        foreach ($cursos as $l) {
            $andamento = $l['fim'] >= $hojeIso;
            if ($andamento && ! in_array(trim($l['staedi']), self::EM_ANDAMENTO, true)) {
                continue; // edição encerrada no sistema antes da data prevista
            }
            $saida[(int) $l['codpes']][$andamento ? 'ministrando' : 'ministrados'][] = self::curso($l) + [
                // a mesma edição para todos que a ministraram: junta as pessoas na lista por curso (ExtensaoPorCurso)
                'codigo' => trim((string) $l['codcurceu']).'-'.trim((string) $l['codedicurceu']),
                // na ordem: coordenação antes de ministrante
                'papeis' => array_values(array_intersect(['Coordenação', 'Vice-coordenação', 'Ministrante'], $l['papeis'])),
            ];
        }

        return array_map(fn ($p) => [
            'ministrando' => self::ordenar($p['ministrando'] ?? [], false),
            'ministrados' => self::ordenar($p['ministrados'] ?? [], true),
        ], $saida);
    }

    /** Cursos que cada pessoa fez e concluiu com aprovação: [codpes => [...]], do mais recente para o mais antigo */
    public function concluidos(array $codpes): array
    {
        $this->conectar();

        // a consulta completa é lenta por pessoa: antes, quem tem alguma aprovação (dezenas de milhares, em segundos)
        $aprovados = array_column(DB::fetchAll("SELECT DISTINCT codpes FROM MATRICULACURSOCEU
            WHERE stamtrcurceu = 'ENC' AND rstmtrcur = 'APR'"), 'codpes');
        if (! $aprovados) {
            throw new RuntimeException('O replicado não retornou nenhuma matrícula aprovada em curso de extensão: consulta incompleta.');
        }
        $pessoas = array_values(array_intersect(array_map('intval', $codpes), array_map('intval', $aprovados)));

        $cursos = [];
        foreach (array_chunk($pessoas, 100) as $lote) {
            // as datas da matrícula são as do certificado; sem elas, as do oferecimento
            $linhas = DB::fetchAll("SELECT m.codpes, m.codcurceu, m.codedicurceu, c.nomcurceu AS nome, mo.dscmdlceu AS modalidade, c.fmtcurceu AS formato,
                    convert(varchar(10), coalesce(m.dtainiprj, e.dtainiofeedi), 23) AS inicio,
                    convert(varchar(10), coalesce(m.dtafimprj, e.dtafimofeedi), 23) AS fim,
                    (SELECT min(o.codofeatvceu) FROM OFERECIMENTOATIVIDADECEU o WHERE o.codund = m.codund AND o.codcurceu = m.codcurceu
                        AND o.codedicurceu = m.codedicurceu AND o.numseqofeedi = m.numseqofeedi) AS codofeatvceu
                FROM MATRICULACURSOCEU m
                JOIN EDICAOCURSOOFECEU e ON e.codund = m.codund AND e.codcurceu = m.codcurceu
                    AND e.codedicurceu = m.codedicurceu AND e.numseqofeedi = m.numseqofeedi
                JOIN CURSOCEU c ON c.codund = m.codund AND c.codcurceu = m.codcurceu
                LEFT JOIN MODALIDCURSOCEU mo ON mo.codmdlceu = c.codmdlceu
                WHERE m.stamtrcurceu = 'ENC' AND m.rstmtrcur = 'APR' AND m.codpes IN (".implode(',', $lote).')');
            foreach ($linhas as $l) {
                // a mesma edição uma vez só, mesmo com matrícula em mais de um oferecimento (fica o de menor código)
                $chave = $l['codcurceu'].'-'.$l['codedicurceu'];
                $anterior = $cursos[(int) $l['codpes']][$chave] ?? null;
                if (! $anterior || ($l['codofeatvceu'] && (! $anterior['atividade'] || (int) $l['codofeatvceu'] < $anterior['atividade']))) {
                    $cursos[(int) $l['codpes']][$chave] = self::curso($l);
                }
            }
        }

        return array_map(fn ($lista) => self::ordenar(array_values($lista), true), $cursos);
    }

    /** No formato que vai para o banco */
    private static function curso(array $l): array
    {
        return [
            'nome' => trim((string) $l['nome']),
            'modalidade' => trim((string) $l['modalidade']) ?: null,
            'a_distancia' => trim((string) $l['formato']) === 'DIST',
            'inicio' => $l['inicio'],
            'fim' => $l['fim'],
            'atividade' => (int) ($l['codofeatvceu'] ?? 0) ?: null, // cod_oferecimentoatv do Apolo (Extensao::linkApolo)
        ];
    }

    /** Pelo nome ou, nos que terminaram, do mais recente para o mais antigo */
    private static function ordenar(array $cursos, bool $recentesPrimeiro): array
    {
        usort($cursos, fn ($a, $b) => $recentesPrimeiro
            ? [$b['fim'], mb_strtolower($a['nome'])] <=> [$a['fim'], mb_strtolower($b['nome'])]
            : [mb_strtolower($a['nome']), $a['inicio']] <=> [mb_strtolower($b['nome']), $b['inicio']]);

        return $cursos;
    }
}

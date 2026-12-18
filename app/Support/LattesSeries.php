<?php

namespace App\Support;

/** Gráficos por ano da página do Lattes, contados nas listas já gravadas (Lattes::producao). */
class LattesSeries
{
    /**
     * título => [[grupo, lista de LattesProducao::TIPOS, singular, plural], ...], em ordem de preferência.
     * Textos de jornal ficam fora da produção acadêmica, para uma coluna semanal não parecer um pico de artigos.
     * Participações em eventos ficam fora porque repetem parte das apresentações.
     */
    const GRAFICOS = [
        'Artigos, livros e capítulos' => [
            ['Publicações', 'Artigos em periódicos', 'artigo', 'artigos'],
            ['Publicações', 'Livros', 'livro', 'livros'],
            ['Publicações', 'Capítulos de livros', 'capítulo', 'capítulos'],
        ],
        'Orientações concluídas' => [
            ['Orientações', 'Pós-doutorado', 'pós-doutorado', 'pós-doutorados'],
            ['Orientações', 'Doutorado', 'doutorado', 'doutorados'],
            ['Orientações', 'Mestrado', 'mestrado', 'mestrados'],
            ['Orientações', 'Iniciação científica, TCC e outras', 'IC, TCC ou outra', 'IC, TCC e outras'],
        ],
        'Apresentações de trabalho' => [
            ['Eventos', 'Apresentações de trabalho', 'apresentação', 'apresentações'],
        ],
        'Imprensa, rádio e TV' => [
            ['Publicações', 'Textos em jornais e revistas', 'texto', 'textos'],
            ['Mídia, cursos e divulgação', 'Entrevistas e programas de rádio e TV', 'entrevista ou programa', 'entrevistas e programas'],
        ],
        'Participações em bancas' => [
            ['Bancas', 'Doutorado', 'doutorado', 'doutorados'],
            ['Bancas', 'Mestrado', 'mestrado', 'mestrados'],
            ['Bancas', 'Qualificação', 'qualificação', 'qualificações'],
            ['Bancas', 'Graduação e especialização', 'graduação ou especialização', 'graduação e especialização'],
            ['Bancas', 'Livre-docência, titular e concursos', 'concurso', 'concursos'],
            ['Bancas', 'Outras bancas e comissões julgadoras', 'outra', 'outras'],
        ],
    ];

    const MAXIMO = 4;         // gráficos por página

    const MINIMO_DE_ANOS = 4; // com menos anos diferentes, não há evolução para mostrar

    const PERIODO = 50;       // anos; o que for mais antigo (ou digitado errado) fica só nas listas

    /** @return ?array{inicio: int, fim: int, fora: int, graficos: array} null quando não há o que mostrar */
    public static function montar(?array $producao, int $anoAtual): ?array
    {
        $series = [];
        foreach (self::GRAFICOS as $titulo => $listas) {
            $porAno = [];
            foreach ($listas as $n => [$grupo, $lista]) {
                foreach ($producao[$grupo][$lista] ?? [] as $item) {
                    $ano = (int) $item['ano'];
                    $porAno[$ano][$n] = ($porAno[$ano][$n] ?? 0) + 1;
                }
            }
            $visiveis = array_filter($porAno, fn ($ano) => $ano > $anoAtual - self::PERIODO && $ano <= $anoAtual, ARRAY_FILTER_USE_KEY);
            if (count($visiveis) >= self::MINIMO_DE_ANOS && count($series) < self::MAXIMO) {
                $series[$titulo] = [$visiveis, array_sum(array_map('array_sum', array_diff_key($porAno, $visiveis)))];
            }
        }
        if (! $series) {
            return null;
        }

        // o mesmo período em todos, para comparar um com o outro
        $inicio = min($anoAtual - 9, ...array_map(fn ($s) => min(array_keys($s[0])), array_values($series)));
        $graficos = [];
        foreach ($series as $titulo => [$porAno]) {
            $soma = [];
            $anos = [];
            foreach (range($inicio, $anoAtual) as $ano) {
                $partes = $porAno[$ano] ?? [];
                foreach ($partes as $n => $q) {
                    $soma[$n] = ($soma[$n] ?? 0) + $q;
                }
                $anos[$ano] = ['total' => array_sum($partes), 'texto' => self::texto($titulo, $partes)];
            }
            $totais = array_column($anos, 'total');
            $maximo = max($totais);
            $graficos[$titulo] = [
                'anos' => $anos,
                'maximo' => $maximo,
                'pico' => $inicio + max(array_keys($totais, $maximo)), // em caso de empate, o mais recente
                'resumo' => self::texto($titulo, $soma),
            ];
        }

        return ['inicio' => $inicio, 'fim' => $anoAtual, 'fora' => array_sum(array_column($series, 1)), 'graficos' => $graficos];
    }

    /** "3 artigos · 1 livro" */
    private static function texto(string $titulo, array $partes): string
    {
        ksort($partes);

        return implode(' · ', array_map(
            fn ($n, $q) => $q.' '.self::GRAFICOS[$titulo][$n][$q === 1 ? 2 : 3], array_keys($partes), $partes
        )) ?: 'nenhum registro';
    }
}

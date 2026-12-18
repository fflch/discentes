<?php

namespace App\Support;

use SimpleXMLElement;

/** Extrai do XML do Lattes as informações mostradas no site do aluno. */
class LattesXml
{
    /** Aumente ao mudar o que é extraído: o próximo lattes:sync baixa de novo todos os currículos. */
    const VERSAO = 3; // 3: nuvens de palavras-chave e coautores, orientações em andamento estruturadas

    const FORMACAO = [
        'GRADUACAO' => 'Graduação',
        'ESPECIALIZACAO' => 'Especialização',
        'MESTRADO' => 'Mestrado',
        'MESTRADO-PROFISSIONALIZANTE' => 'Mestrado profissionalizante',
        'DOUTORADO' => 'Doutorado',
        'POS-DOUTORADO' => 'Pós-doutorado',
        'LIVRE-DOCENCIA' => 'Livre-docência',
    ];

    /**
     * Números do topo: nome => [grupo, lista] de LattesProducao::TIPOS; sem lista, soma o grupo todo.
     * São contados nas próprias listas, para o total nunca divergir do que aparece embaixo.
     */
    const ESTATISTICAS = [
        'Artigos' => ['Publicações', 'Artigos em periódicos'],
        'Livros' => ['Publicações', 'Livros'],
        'Capítulos' => ['Publicações', 'Capítulos de livros'],
        'Apresentações de trabalho' => ['Eventos', 'Apresentações de trabalho'],
        'Eventos organizados' => ['Eventos', 'Organização de eventos'],
        'Participações em eventos' => ['Eventos', 'Participações em eventos'],
        'Orientações de mestrado concluídas' => ['Orientações', 'Mestrado'],
        'Orientações de doutorado concluídas' => ['Orientações', 'Doutorado'],
        'Supervisões de pós-doutorado concluídas' => ['Orientações', 'Pós-doutorado'],
        'Participações em bancas' => ['Bancas', null],
    ];

    /** @return array{resumo: ?string, formacao: array, estatisticas: array, premios: array, orcid: ?string, perfil: array, producao: array} */
    public static function extrair(SimpleXMLElement $xml): array
    {
        $texto = LattesProducao::texto(...);

        $formacao = [];
        foreach (self::FORMACAO as $tag => $titulo) {
            foreach ($xml->xpath("//FORMACAO-ACADEMICA-TITULACAO/{$tag}") as $f) {
                $formacao[] = [
                    'titulo' => $titulo,
                    'curso' => $texto($f['NOME-CURSO']) ?: null,
                    'instituicao' => $texto($f['NOME-INSTITUICAO']),
                    'ano' => $texto($f['ANO-DE-CONCLUSAO']) ?: $texto($f['ANO-DE-OBTENCAO-DO-TITULO']) ?: null,
                    'situacao' => ['EM_ANDAMENTO' => 'em andamento', 'INCOMPLETO' => 'incompleto'][(string) $f['STATUS-DO-CURSO']] ?? null,
                ];
            }
        }

        $premios = array_map(fn ($p) => [
            'nome' => $texto($p['NOME-DO-PREMIO-OU-TITULO']),
            'ano' => $texto($p['ANO-DA-PREMIACAO']) ?: null,
        ], $xml->xpath('//PREMIO-TITULO'));
        usort($premios, fn ($a, $b) => $a['ano'] <=> $b['ano']);

        $producao = LattesProducao::extrair($xml);

        return [
            'resumo' => $texto($xml->{'DADOS-GERAIS'}->{'RESUMO-CV'}['TEXTO-RESUMO-CV-RH']) ?: null,
            'formacao' => $formacao,
            'estatisticas' => array_map(fn ($e) => $e[1]
                ? count($producao[$e[0]][$e[1]] ?? [])
                : array_sum(array_map('count', $producao[$e[0]] ?? [])), self::ESTATISTICAS),
            'premios' => $premios,
            'orcid' => preg_match('/\d{4}-\d{4}-\d{4}-\d{3}[\dX]/', (string) $xml->{'DADOS-GERAIS'}['ORCID-ID'], $m) ? $m[0] : null,
            'perfil' => ['versao' => self::VERSAO] + LattesProducao::perfil($xml) + ['nuvens' => LattesNuvens::extrair($xml), 'orientacoes' => LattesProducao::orientacoesEmAndamento($xml)],
            'producao' => $producao,
        ];
    }
}

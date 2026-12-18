<?php

namespace App\Support;

use Illuminate\Support\Str;
use SimpleXMLElement;

/**
 * Listas do Lattes: publicações, eventos, orientações, bancas e mídia.
 * Para mostrar mais uma, acrescente em TIPOS e aumente LattesXml::VERSAO.
 */
class LattesProducao
{
    /**
     * grupo => [título => [tags do XML, atributos que formam a linha de detalhe]].
     * Os atributos vêm de DADOS-BASICOS-* e DETALHAMENTO-*; "v. VOLUME" põe "v. " antes do valor de VOLUME.
     */
    const TIPOS = [
        'Publicações' => [
            'Artigos em periódicos' => [['ARTIGO-PUBLICADO'],
                ['TITULO-DO-PERIODICO-OU-REVISTA', 'v. VOLUME', 'n. FASCICULO', 'p. PAGINAS']],
            'Artigos aceitos para publicação' => [['ARTIGO-ACEITO-PARA-PUBLICACAO'], ['TITULO-DO-PERIODICO-OU-REVISTA']],
            'Livros' => [['LIVRO-PUBLICADO-OU-ORGANIZADO'], ['CIDADE-DA-EDITORA', 'NOME-DA-EDITORA']],
            'Capítulos de livros' => [['CAPITULO-DE-LIVRO-PUBLICADO'],
                ['Em: TITULO-DO-LIVRO', 'CIDADE-DA-EDITORA', 'NOME-DA-EDITORA', 'p. PAGINAS']],
            'Trabalhos publicados em anais de eventos' => [['TRABALHO-EM-EVENTOS'], ['NATUREZA', 'NOME-DO-EVENTO', 'CIDADE-DO-EVENTO', 'p. PAGINAS']],
            'Textos em jornais e revistas' => [['TEXTO-EM-JORNAL-OU-REVISTA'], ['TITULO-DO-JORNAL-OU-REVISTA', 'LOCAL-DE-PUBLICACAO']],
            'Traduções' => [['TRADUCAO'], ['Autoria: NOME-DO-AUTOR-TRADUZIDO', 'CIDADE-DA-EDITORA', 'EDITORA-DA-TRADUCAO']],
            'Prefácios e posfácios' => [['PREFACIO-POSFACIO'], ['TITULO-DA-PUBLICACAO', 'EDITORA-DO-PREFACIO-POSFACIO']],
            'Outras publicações' => [['OUTRA-PRODUCAO-BIBLIOGRAFICA'], ['NATUREZA', 'EDITORA']],
        ],
        'Eventos' => [
            'Apresentações de trabalho' => [['APRESENTACAO-DE-TRABALHO'], ['NATUREZA', 'NOME-DO-EVENTO', 'CIDADE-DA-APRESENTACAO']],
            'Organização de eventos' => [['ORGANIZACAO-DE-EVENTO'], ['INSTITUICAO-PROMOTORA', 'CIDADE']],
            // muitas pessoas registram a mesma ida a um evento aqui e em apresentações: não some as duas listas
            'Participações em eventos' => [[
                'PARTICIPACAO-EM-CONGRESSO', 'PARTICIPACAO-EM-ENCONTRO', 'PARTICIPACAO-EM-SEMINARIO', 'PARTICIPACAO-EM-SIMPOSIO',
                'PARTICIPACAO-EM-OFICINA', 'PARTICIPACAO-EM-FEIRA', 'PARTICIPACAO-EM-EXPOSICAO', 'PARTICIPACAO-EM-OLIMPIADA',
                'OUTRAS-PARTICIPACOES-EM-EVENTOS-CONGRESSOS',
            ], ['NOME-DO-EVENTO', 'CIDADE-DO-EVENTO', 'TIPO-PARTICIPACAO']],
        ],
        'Orientações' => [
            'Em andamento' => [[
                'ORIENTACAO-EM-ANDAMENTO-DE-POS-DOUTORADO', 'ORIENTACAO-EM-ANDAMENTO-DE-DOUTORADO', 'ORIENTACAO-EM-ANDAMENTO-DE-MESTRADO',
                'ORIENTACAO-EM-ANDAMENTO-DE-APERFEICOAMENTO-ESPECIALIZACAO', 'ORIENTACAO-EM-ANDAMENTO-DE-GRADUACAO',
                'ORIENTACAO-EM-ANDAMENTO-DE-INICIACAO-CIENTIFICA', 'OUTRAS-ORIENTACOES-EM-ANDAMENTO',
            ], ['NOME-DO-ORIENTANDO', 'NATUREZA', 'NOME-INSTITUICAO']],
            'Pós-doutorado' => [['ORIENTACOES-CONCLUIDAS-PARA-POS-DOUTORADO'], ['NOME-DO-ORIENTADO', 'NOME-DA-INSTITUICAO']],
            'Doutorado' => [['ORIENTACOES-CONCLUIDAS-PARA-DOUTORADO'], ['NOME-DO-ORIENTADO', 'NOME-DO-CURSO', 'NOME-DA-INSTITUICAO']],
            'Mestrado' => [['ORIENTACOES-CONCLUIDAS-PARA-MESTRADO'], ['NOME-DO-ORIENTADO', 'NOME-DO-CURSO', 'NOME-DA-INSTITUICAO']],
            'Iniciação científica, TCC e outras' => [['OUTRAS-ORIENTACOES-CONCLUIDAS'], ['NOME-DO-ORIENTADO', 'NATUREZA', 'NOME-DA-INSTITUICAO']],
        ],
        'Bancas' => [
            'Doutorado' => [['PARTICIPACAO-EM-BANCA-DE-DOUTORADO'], ['NOME-DO-CANDIDATO', 'NOME-INSTITUICAO']],
            'Mestrado' => [['PARTICIPACAO-EM-BANCA-DE-MESTRADO'], ['NOME-DO-CANDIDATO', 'NOME-INSTITUICAO']],
            'Qualificação' => [['PARTICIPACAO-EM-BANCA-DE-EXAME-QUALIFICACAO'], ['NOME-DO-CANDIDATO', 'NATUREZA', 'NOME-INSTITUICAO']],
            'Graduação e especialização' => [[
                'PARTICIPACAO-EM-BANCA-DE-GRADUACAO', 'PARTICIPACAO-EM-BANCA-DE-APERFEICOAMENTO-ESPECIALIZACAO',
            ], ['NOME-DO-CANDIDATO', 'NATUREZA', 'NOME-INSTITUICAO']],
            'Livre-docência, titular e concursos' => [[
                'BANCA-JULGADORA-PARA-LIVRE-DOCENCIA', 'BANCA-JULGADORA-PARA-PROFESSOR-TITULAR', 'BANCA-JULGADORA-PARA-CONCURSO-PUBLICO',
            ], ['NATUREZA', 'NOME-INSTITUICAO']],
            'Outras bancas e comissões julgadoras' => [[
                'OUTRAS-PARTICIPACOES-EM-BANCA', 'OUTRAS-BANCAS-JULGADORAS', 'BANCA-JULGADORA-PARA-AVALIACAO-CURSOS',
            ], ['NOME-DO-CANDIDATO', 'NATUREZA', 'NOME-INSTITUICAO']],
        ],
        'Mídia, cursos e divulgação' => [
            'Entrevistas e programas de rádio e TV' => [['PROGRAMA-DE-RADIO-OU-TV'], ['NATUREZA', 'EMISSORA']],
            'Cursos de curta duração' => [['CURSO-DE-CURTA-DURACAO-MINISTRADO'], ['INSTITUICAO-PROMOTORA-DO-CURSO', 'CIDADE']],
            'Sites, blogs e redes sociais' => [['MIDIA-SOCIAL-WEBSITE-BLOG'], ['NATUREZA', 'TEMA']],
            'Material didático' => [['DESENVOLVIMENTO-DE-MATERIAL-DIDATICO-OU-INSTRUCIONAL'], ['NATUREZA']],
        ],
    ];

    /** Códigos do Lattes que perdem os acentos */
    const NOMES = [
        'INICIACAO_CIENTIFICA' => 'Iniciação científica',
        'TRABALHO_DE_CONCLUSAO_DE_CURSO_GRADUACAO' => 'Trabalho de conclusão de curso',
        'MONOGRAFIA_DE_CONCLUSAO_DE_CURSO_APERFEICOAMENTO_E_ESPECIALIZACAO' => 'Monografia de especialização',
        'ORIENTACAO-DE-OUTRA-NATUREZA' => 'Outra orientação',
        'COMENTARIO' => 'Comentário',
        'COMUNICACAO' => 'Comunicação',
        'CONFERENCIA' => 'Conferência',
        'SEMINARIO' => 'Seminário',
        'SIMPOSIO' => 'Simpósio',
        'MIDIA_SOCIAL' => 'Mídia social',
        'REDE_SOCIAL' => 'Rede social',
        'FORUM' => 'Fórum',
        'PROGRAMA' => 'Programa',
        'COMPLETO' => 'Trabalho completo',
        'RESUMO' => 'Resumo',
    ];

    /** [grupo => [título => [['ano', 'titulo', 'autores', 'detalhe', 'link'], ...]]], do mais recente para o mais antigo */
    public static function extrair(SimpleXMLElement $xml): array
    {
        $producao = [];
        foreach (self::TIPOS as $grupo => $tipos) {
            foreach ($tipos as $titulo => [$tags, $detalhes]) {
                $itens = [];
                foreach ($tags as $tag) {
                    foreach ($xml->xpath('//'.$tag) as $no) {
                        $itens[] = self::item($no, $detalhes);
                    }
                }
                $itens = array_values(array_filter($itens, fn ($i) => $i['titulo'] !== ''));
                if ($itens) {
                    usort($itens, fn ($a, $b) => $b['ano'] <=> $a['ano']);
                    $producao[$grupo][$titulo] = $itens;
                }
            }
        }

        return $producao;
    }

    /** Áreas, idiomas, linhas e projetos de pesquisa */
    public static function perfil(SimpleXMLElement $xml): array
    {
        $projetos = [];
        foreach ($xml->xpath('//PROJETO-DE-PESQUISA') as $p) {
            $projetos[] = [
                'titulo' => self::texto($p['NOME-DO-PROJETO']),
                'inicio' => self::texto($p['ANO-INICIO']),
                'fim' => self::texto($p['ANO-FIM']),
                'desativado' => (string) $p['SITUACAO'] === 'DESATIVADO',
                // o Lattes também guarda aqui projetos de extensão, ensino e desenvolvimento
                'natureza' => ['EXTENSAO' => 'Extensão', 'ENSINO' => 'Ensino', 'DESENVOLVIMENTO' => 'Desenvolvimento'][(string) $p['NATUREZA']] ?? null,
                'descricao' => self::texto($p['DESCRICAO-DO-PROJETO']),
                'financiadores' => array_values(array_unique(array_filter(
                    array_map(fn ($f) => self::texto($f['NOME-INSTITUICAO']), $p->xpath('.//FINANCIADOR-DO-PROJETO'))
                ))),
            ];
        }
        $aberto = fn ($p) => $p['fim'] === '' && ! $p['desativado'];
        usort($projetos, fn ($a, $b) => [$aberto($b), $b['inicio']] <=> [$aberto($a), $a['inicio']]);

        // a mesma linha ou projeto pode estar em mais de um vínculo; com outro período, é outro projeto
        $unicos = fn (array $itens) => collect($itens)->filter(fn ($i) => $i['titulo'] !== '')
            ->unique(fn ($i) => Str::lower($i['titulo']).'|'.($i['inicio'] ?? '').'|'.($i['fim'] ?? ''))->values()->all();

        return [
            'areas' => array_values(array_unique(array_filter(array_map(fn ($a) => implode(' / ', array_filter([
                self::texto($a['NOME-DA-AREA-DO-CONHECIMENTO']),
                self::texto($a['NOME-DA-SUB-AREA-DO-CONHECIMENTO']),
                self::texto($a['NOME-DA-ESPECIALIDADE']),
            ])), $xml->xpath('//AREA-DE-ATUACAO'))))),
            'idiomas' => array_values(array_filter(array_map(fn ($i) => self::texto($i['DESCRICAO-DO-IDIOMA']), $xml->xpath('//IDIOMAS/IDIOMA')))),
            'linhas' => $unicos(array_map(fn ($l) => [
                'titulo' => self::texto($l['TITULO-DA-LINHA-DE-PESQUISA']),
                'descricao' => self::texto($l['OBJETIVOS-LINHA-DE-PESQUISA']),
            ], $xml->xpath('//LINHA-DE-PESQUISA[not(@FLAG-LINHA-DE-PESQUISA-ATIVA="NAO")]'))),
            'projetos' => $unicos($projetos),
        ];
    }

    /**
     * Orientações em andamento declaradas no Lattes, para completar as do replicado da FFLCH, que não tem
     * as de programas de outras unidades (PROCAM, IEA...). Só os tipos que a página de orientações mostra.
     */
    public static function orientacoesEmAndamento(SimpleXMLElement $xml): array
    {
        $tipos = ['POS-DOUTORADO' => 'Pós-doutorado', 'DOUTORADO' => 'Doutorado', 'MESTRADO' => 'Mestrado', 'INICIACAO-CIENTIFICA' => 'Iniciação científica'];
        $lista = [];
        foreach ($tipos as $tag => $tipo) {
            foreach ($xml->xpath("//ORIENTACAO-EM-ANDAMENTO-DE-{$tag}") as $no) {
                $b = $no->{"DADOS-BASICOS-DA-ORIENTACAO-EM-ANDAMENTO-DE-{$tag}"};
                $d = $no->{"DETALHAMENTO-DA-ORIENTACAO-EM-ANDAMENTO-DE-{$tag}"};
                $nome = self::texto($d['NOME-DO-ORIENTANDO']);
                if ($nome === '') {
                    continue;
                }
                $curso = self::texto($d['NOME-CURSO']);
                $lista[] = [
                    'tipo' => $tipo,
                    'nome' => $nome,
                    'titulo' => self::pontuacao(self::texto($b['TITULO-DO-TRABALHO'])),
                    // "CIÊNCIA AMBIENTAL" => "Ciência ambiental"
                    'curso' => preg_match('/\p{Ll}/u', $curso) ? $curso : Str::ucfirst(mb_strtolower($curso)),
                    'coorientacao' => (string) $d['TIPO-DE-ORIENTACAO'] === 'CO_ORIENTADOR',
                    'ano' => self::texto($b['ANO']),
                ];
            }
        }

        return $lista;
    }

    /** O texto do Lattes vem com entidades HTML codificadas duas vezes (&amp;quot;) e com aspas e travessões do Windows estragados */
    public static function texto(mixed $valor): string
    {
        $texto = html_entity_decode((string) $valor, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // aspas e travessões do Windows-1252 lidos como caracteres de controle
        $texto = preg_replace_callback('/[\x{80}-\x{9F}]/u',
            fn ($m) => mb_convert_encoding(chr(mb_ord($m[0], 'UTF-8')), 'UTF-8', 'Windows-1252'), $texto) ?? $texto;

        return trim($texto);
    }

    /**
     * Em parte dos currículos esses caracteres já chegam trocados por "?". Só conserta onde não pode ser
     * uma interrogação de verdade: "Brazil?s", "l?histoire", "?alto risco?", "1933 ? 34".
     */
    private static function pontuacao(string $texto): string
    {
        return preg_replace([
            '/(?<=\p{L})\?(?=(?:s|t|re|ll)(?!\p{L}))/u',
            '/(?<!\p{L})([dl]|qu)\?(?=[aeiouhyàâéèêëîïôœ]\p{L})/iu',
            '/(?<!\p{L})([jnsmc])\?(?=[aeiouhyàâéèêëîïôœ]\p{L}{2})/iu',
            '/(?<![^\s(])\?(?=\p{L})([^?]*[^\s?])\?(?![\p{L}\p{N}])/u',
            '/(?<=\d) \? (?=\d)/u',
        ], ['’', '$1’', '$1’', '“$1”', ' – '], $texto) ?? $texto;
    }

    private static function item(SimpleXMLElement $no, array $detalhes): array
    {
        $titulo = $ingles = $ano = '';
        $a = [];
        foreach ($no->children() as $nome => $filho) {
            $basico = str_starts_with($nome, 'DADOS-BASICOS');
            if (! $basico && ! str_starts_with($nome, 'DETALHAMENTO')) {
                continue;
            }
            foreach ($filho->attributes() as $chave => $valor) {
                $valor = self::texto($valor);
                if ($valor !== '' && $basico && preg_match('/^TITULO.*-INGLES$/', $chave)) {
                    $ingles = $valor;
                }
                if (str_ends_with($chave, '-INGLES') || $valor === '') {
                    continue;
                }
                $a[$chave] = $valor;
                if ($basico && str_starts_with($chave, 'TITULO')) {
                    $titulo = $titulo ?: $valor;
                } elseif ($basico && str_starts_with($chave, 'ANO')) {
                    $ano = $ano ?: $valor;
                }
            }
        }
        $a['PAGINAS'] = implode('-', array_unique(array_filter([$a['PAGINA-INICIAL'] ?? '', $a['PAGINA-FINAL'] ?? ''])));

        // Nem tudo tem título: supervisão de pós-doutorado, por exemplo, só tem o nome da pessoa
        $titulo = $titulo ?: $ingles ?: $a['NOME-DO-EVENTO'] ?? $a['NOME-DO-ORIENTADO'] ?? $a['NOME-DO-ORIENTANDO'] ?? $a['NOME-DO-CANDIDATO'] ?? '';

        $partes = [];
        foreach ($detalhes as $d) {
            $chave = Str::afterLast($d, ' ');
            $valor = $a[$chave] ?? '';
            if ($valor !== '' && $valor !== $titulo) {
                $partes[] = Str::beforeLast($d, $chave).self::nome($valor);
            }
        }

        // registro com dados mas sem nenhum nome continua na lista, para o total bater com o do Lattes
        $titulo = $titulo ?: ($ano !== '' && $partes ? 'Sem título no Lattes' : '');

        return [
            'ano' => $ano,
            'titulo' => self::pontuacao($titulo),
            'autores' => self::autores($no),
            'detalhe' => self::pontuacao(implode(', ', array_unique($partes))),
            'link' => self::link($a),
        ];
    }

    /** Só quando há mais de uma pessoa: sozinho, é a própria pessoa */
    private static function autores(SimpleXMLElement $no): ?string
    {
        $autores = [];
        foreach ($no->{'AUTORES'} as $autor) {
            $autores[] = [(int) $autor['ORDEM-DE-AUTORIA'],
                self::texto(Str::before(self::texto($autor['NOME-PARA-CITACAO']), ';')) ?: self::texto($autor['NOME-COMPLETO-DO-AUTOR'])];
        }
        sort($autores);
        $nomes = array_filter(array_column($autores, 1));

        return count($nomes) < 2 ? null : implode('; ', array_slice($nomes, 0, 6)).(count($nomes) > 6 ? ' et al.' : '');
    }

    /** "INICIACAO_CIENTIFICA" => "Iniciação científica"; siglas e nomes próprios ficam como estão */
    private static function nome(string $valor): string
    {
        return self::NOMES[$valor] ?? (preg_match('/^([A-Z]+_[A-Z_]+|CONGRESSO|ENTREVISTA|OUTRA|OUTRO|BLOG|SITE|MESA_REDONDA)$/', $valor)
            ? Str::ucfirst(Str::lower(str_replace('_', ' ', $valor))) : $valor);
    }

    private static function link(array $a): ?string
    {
        if (preg_match('~10\.\d{4,9}/\S+~', $a['DOI'] ?? '', $m)) {
            return 'https://doi.org/'.$m[0];
        }
        // o endereço costuma vir entre colchetes; só http(s) vira link
        $url = trim($a['HOME-PAGE-DO-TRABALHO'] ?? $a['HOME-PAGE'] ?? '', " []\t\n\r");

        return preg_match('~^https?://[^\s"<>]+$~i', $url) ? $url : null;
    }
}

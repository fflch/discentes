<?php

namespace App\Support;

use App\Models\Site;
use Illuminate\Support\Str;

/**
 * Páginas de conteúdo automático, copiado do replicado. Vêm todas no menu (Site::booted); a pessoa escolhe se e onde aparecem
 * e, bloco a bloco, o que mostram, em que ordem e o que vem fechado (SECOES), como no sistema dos docentes.
 * Para alunos fazem sentido o Lattes e os cursos de cultura e extensão: orientações e disciplinas são de docentes.
 */
class PaginasProntas
{
    const TODAS = [
        'lattes' => ['titulo' => 'Lattes', 'slug' => 'lattes', 'descricao' => 'Currículo Lattes'],
        'extensao' => ['titulo' => 'Cursos de extensão', 'slug' => 'cursos-de-extensao', 'descricao' => 'Cursos de cultura e extensão que você ministrou ou concluiu'],
    ];

    /**
     * Blocos de cada página, na ordem padrão: chave => nome que a pessoa vê nas configurações.
     * A pessoa escolhe quais aparecem e em que ordem (sites.secoes_prontas). Os grupos da produção do Lattes
     * entram depois destes, um por grupo de LattesProducao::TIPOS (secoesDe).
     * Um bloco novo aparece para todos; para quem já mudou a ordem, no fim da página.
     */
    const SECOES = [
        'lattes' => [
            'numeros' => 'Números em destaque',
            'indice' => 'Atalhos para as seções',
            'resumo' => 'Resumo',
            'premios' => 'Prêmios e títulos',
            'formacao' => 'Formação acadêmica',
            'areas' => 'Áreas de atuação e idiomas',
            'graficos' => 'Gráficos ao longo dos anos',
            'nuvens' => 'Temas e coautorias',
            'linhas' => 'Linhas de pesquisa',
            'projetos' => 'Projetos',
        ],
        'extensao' => [
            'ministrando' => 'Ministrando agora',
            'ministrados' => 'Cursos que ministrou',
            'concluidos' => 'Cursos que concluiu',
        ],
    ];

    /** Blocos que não recolhem: o resto pode vir fechado, só com o título (sites.secoes_prontas[$tipo]['fechadas']) */
    const SEMPRE_ABERTAS = ['lattes' => ['numeros', 'indice']];

    /** Todos os blocos de uma página, na ordem padrão: chave => nome */
    public static function secoesDe(string $tipo): array
    {
        $secoes = self::SECOES[$tipo] ?? [];
        if ($tipo === 'lattes') {
            foreach (array_keys(LattesProducao::TIPOS) as $grupo) {
                $secoes[self::grupo($grupo)] = $grupo;
            }
        }

        return $secoes;
    }

    /** Chave do bloco de um grupo da produção do Lattes ("Publicações" => "publicacoes") */
    public static function grupo(string $grupo): string
    {
        return Str::slug($grupo);
    }

    /**
     * Chaves dos blocos que a página mostra, na ordem. $config: sites.secoes_prontas.
     * Sem escolha, todos, na ordem padrão. Chaves que não existem mais são ignoradas.
     *
     * @return string[]
     */
    public static function secoes(string $tipo, ?array $config): array
    {
        $todas = array_keys(self::secoesDe($tipo));
        $escolha = $config[$tipo] ?? [];
        $ordem = array_values(array_unique(array_merge(array_intersect((array) ($escolha['ordem'] ?? []), $todas), $todas)));

        return array_values(array_diff($ordem, (array) ($escolha['ocultas'] ?? [])));
    }

    /** Se o bloco pode vir fechado */
    public static function recolhe(string $tipo, string $chave): bool
    {
        return ! in_array($chave, self::SEMPRE_ABERTAS[$tipo] ?? [], true);
    }

    /**
     * Chaves dos blocos que vêm fechados, só com o título: o visitante clica para abrir. Sem escolha, todos abertos.
     *
     * @return string[]
     */
    public static function fechadas(string $tipo, ?array $config): array
    {
        return array_values(array_filter((array) ($config[$tipo]['fechadas'] ?? []), fn ($c) => is_string($c) && self::recolhe($tipo, $c)));
    }

    /**
     * O que guardar em sites.secoes_prontas[$tipo] a partir da ordem, dos marcados e dos fechados: null se ficou como o padrão,
     * para a página acompanhar blocos novos na posição deles.
     */
    public static function escolha(string $tipo, array $ordem, array $mostrar, array $fechar = []): ?array
    {
        $todas = array_keys(self::secoesDe($tipo));
        $ordem = array_values(array_unique(array_merge(array_intersect($ordem, $todas), $todas)));
        $ocultas = array_values(array_diff($ordem, $mostrar));
        // na ordem da página; um bloco escondido guarda a escolha, para quando voltar
        $fechadas = array_values(array_filter(array_intersect($ordem, $fechar), fn ($c) => self::recolhe($tipo, $c)));
        $escolha = array_filter(['ordem' => $ordem === $todas ? null : $ordem, 'ocultas' => $ocultas ?: null, 'fechadas' => $fechadas ?: null]);

        return $escolha ?: null;
    }

    /** "Tudo", "Tudo fechado", "8 de 15 blocos, 3 fechados"..., para as configurações */
    public static function resumo(string $tipo, ?array $config): string
    {
        $total = count(self::secoesDe($tipo));
        $secoes = self::secoes($tipo, $config);
        $mostra = count($secoes);
        $texto = $mostra === $total ? 'Tudo' : $mostra.' de '.$total.' blocos';
        $fechados = count(array_intersect($secoes, self::fechadas($tipo, $config)));
        $recolhem = count(array_filter($secoes, fn ($c) => self::recolhe($tipo, $c)));
        if ($fechados && $fechados === $recolhem && $mostra === $total) {
            $texto = 'Tudo fechado';
        } elseif ($fechados) {
            $texto .= $fechados === $recolhem ? ', todos fechados' : ', '.$fechados.' '.($fechados === 1 ? 'fechado' : 'fechados');
        }

        return isset($config[$tipo]['ordem']) ? $texto.', em outra ordem' : $texto;
    }

    /** @return string[] */
    public static function slugs(): array
    {
        return array_column(self::TODAS, 'slug');
    }

    /**
     * As que o site pode mostrar, no formato de TODAS: precisam já ter sido copiadas do replicado.
     * Se a pessoa já tinha uma página própria com o mesmo endereço, a dela continua valendo.
     */
    public static function disponiveis(Site $site): array
    {
        $aluno = $site->aluno;
        $ocupados = $site->paginas()->whereIn('slug', self::slugs())->pluck('slug')->all();

        return array_filter(self::TODAS, fn ($p, $tipo) => ! in_array($p['slug'], $ocupados, true)
            && match ($tipo) {
                'lattes' => (bool) $aluno?->lattes,
                'extensao' => (bool) $aluno?->extensao?->temDados(),
                default => false,
            }, ARRAY_FILTER_USE_BOTH);
    }
}

<?php

namespace App\Support;

use App\Models\Aluno;
use App\Models\Extensao;
use App\Models\Site;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

/**
 * O inverso da página de extensão de cada aluno: os cursos que discentes de pós ministram ou ministraram,
 * cada um com quem o ministrou. Sai dos mesmos dados do extensao:sync (extensoes.ministrando e .ministrados).
 */
class ExtensaoPorCurso
{
    /**
     * Discentes de pós-graduação com vínculo ativo que ministram ou ministraram algum curso.
     * Os mesmos da conta da home, que dá a porcentagem sobre os discentes de pós com vínculo.
     * Bloqueados pelo admin ficam de fora.
     */
    public static function ministrantes(): Builder
    {
        return Extensao::where('total_ministrados', '>', 0)
            ->whereHas('aluno', fn ($q) => $q->comVinculo()->where('categoria', Aluno::POS)->whereNull('bloqueado_em'));
    }

    /**
     * Uma entrada por edição: nome, modalidade, a_distancia, inicio, fim, andamento e ministrantes
     * (nome, url da página ou null, papeis). Os em andamento primeiro; depois, do mais recente ao mais antigo.
     */
    public static function cursos(): array
    {
        $extensoes = self::ministrantes()->with('aluno.site.endereco')->get();
        $listados = Site::listados()->pluck('id')->flip(); // só leva para páginas que estão no ar e na home

        $cursos = [];
        foreach ($extensoes as $extensao) {
            $aluno = $extensao->aluno;
            $site = $aluno->site;
            $url = $site && isset($listados[$site->id]) && $site->endereco ? route('site', $site->endereco->slug) : null;

            foreach (['ministrando' => true, 'ministrados' => false] as $campo => $andamento) {
                foreach ($extensao->{$campo} ?? [] as $c) {
                    // dados gravados antes do código da edição: o mesmo nome e as mesmas datas
                    $chave = $c['codigo'] ?? mb_strtolower($c['nome']).'|'.$c['inicio'].'|'.$c['fim'];
                    $cursos[$chave] ??= [
                        'nome' => $c['nome'],
                        'modalidade' => $c['modalidade'] ?? null,
                        'a_distancia' => $c['a_distancia'] ?? false,
                        'inicio' => $c['inicio'],
                        'fim' => $c['fim'],
                        'atividade' => null, // a página da atividade no Apolo (Extensao::linkApolo)
                        'andamento' => false,
                        'ministrantes' => [],
                    ];
                    $curso = &$cursos[$chave];
                    $curso['andamento'] = $curso['andamento'] || $andamento;
                    // cada pessoa pode ter ministrado um oferecimento diferente da edição: o link vai para o de menor código
                    $curso['atividade'] = min(array_filter([$curso['atividade'], $c['atividade'] ?? null]) ?: [null]);
                    // quem ministrou só uma parte da edição: o curso vai do primeiro início ao último fim
                    $curso['inicio'] = min($curso['inicio'], $c['inicio']);
                    $curso['fim'] = max($curso['fim'], $c['fim']);
                    $curso['ministrantes'][] = ['nome' => $aluno->nome, 'url' => $url, 'papeis' => $c['papeis'] ?? []];
                    unset($curso);
                }
            }
        }

        foreach ($cursos as &$curso) {
            usort($curso['ministrantes'], fn ($a, $b) => Str::lower(Str::ascii($a['nome'])) <=> Str::lower(Str::ascii($b['nome'])));
        }
        unset($curso);

        usort($cursos, fn ($a, $b) => [$b['andamento'], $b['fim'], mb_strtolower($a['nome'])]
            <=> [$a['andamento'], $a['fim'], mb_strtolower($b['nome'])]);

        return $cursos;
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Endereco;
use App\Models\Imagem;
use App\Models\MenuItem;
use App\Models\Pagina;
use App\Models\Site;
use App\Support\Idiomas;
use App\Support\PaginasProntas;
use Illuminate\Support\Facades\Gate;
use Uspdev\UspTheme\Facades\UspTheme;

class SiteController extends Controller
{
    public function show(string $slug, ?string $pagina = null)
    {
        [$endereco, $site] = $this->site($slug);
        $topo = $this->topo($site, $endereco, Idiomas::PADRAO);

        $prontas = PaginasProntas::disponiveis($site);
        $inicial = $site->inicial($prontas);
        $pronta = $pagina === null
            ? (isset($prontas[$inicial]) ? $inicial : null)
            : array_search(strtolower($pagina), array_map(fn ($p) => $p['slug'], $prontas), true);
        if ($pronta) {
            // com dados, a página pronta tem endereço público mesmo fora do menu: a pessoa pode divulgá-lo
            $this->montarMenu($site, $endereco->slug, $prontas, $pronta, Idiomas::PADRAO);

            return view('site.'.$pronta, [
                'topo' => $topo,
                'lattes' => $site->aluno?->lattes,
                'extensao' => $site->aluno?->extensao,
                // blocos que a pessoa quer na página, na ordem dela, e os que vêm fechados
                'secoes' => $site->secoes($pronta),
                'fechadas' => $site->fechadas($pronta),
                // o Lattes já mostra a foto em todo caso, no próprio cabeçalho
                'retrato' => $pronta === $inicial && $pronta !== 'lattes' ? $site->foto : null,
            ] + $this->comum($site, $pronta, $prontas, Idiomas::PADRAO));
        }

        $atual = $pagina === null
            ? $site->paginaInicial
            : $site->paginas()->where('slug', strtolower($pagina))->firstOrFail();
        $this->montarMenu($site, $endereco->slug, $prontas, $atual, Idiomas::PADRAO);

        return view('site.show', [
            'topo' => $topo,
            'aluno' => $site->aluno,
            'pagina' => $atual,
            'retrato' => $this->retrato($site, $atual, $atual === null || $atual->id === $site->pagina_inicial_id),
        ] + $this->comum($site, $atual, $prontas, Idiomas::PADRAO));
    }

    /**
     * /fulano/en e /fulano/en/pagina: só as páginas que a pessoa escreveu naquele idioma, sem as automáticas,
     * que existem só em português. Foto e cores são as mesmas do site em português.
     */
    public function idioma(string $slug, string $idioma, ?string $pagina = null)
    {
        [$endereco, $site] = $this->site($slug);
        if (! in_array($idioma, $site->idiomasAtivos(), true)) {
            // idioma desligado: /fulano/en pode ser uma página em português com esse endereço, de antes dos idiomas
            abort_if($pagina !== null, 404);

            return $this->show($slug, $idioma);
        }

        $inicial = $site->paginaInicialEm($idioma);
        $atual = $pagina === null ? $inicial : $site->paginas($idioma)->where('slug', strtolower($pagina))->firstOrFail();
        $this->montarMenu($site, $endereco->slug, [], $atual, $idioma);

        return view('site.show', [
            'topo' => $this->topo($site, $endereco, $idioma),
            'aluno' => null, // o vínculo (curso, programa) vem em português dos sistemas da USP
            'pagina' => $atual,
            'retrato' => $this->retrato($site, $atual, $atual?->id === $inicial?->id),
        ] + $this->comum($site, $atual, [], $idioma));
    }

    /** @return array{Endereco, Site} */
    private function site(string $slug): array
    {
        $endereco = Endereco::where('slug', strtolower($slug))->first();
        $site = $endereco?->site;
        abort_unless($site && $site->publicado(), 404);

        return [$endereco, $site];
    }

    /**
     * No site do aluno, o topo do tema mostra o nome dele e leva à página inicial do idioma.
     * "endereco" é o que se divulga: o link alternativo ou, se não houver, o do e-mail.
     * Com outros idiomas ligados, as bandeiras levam à página inicial de cada um.
     */
    private function topo(Site $site, Endereco $endereco, string $idioma): array
    {
        $inicio = fn (string $slug, string $i) => $i === Idiomas::PADRAO ? route('site', $slug) : route('site.idioma', [$slug, $i]);
        $ativos = $site->idiomasAtivos();

        return [
            'nome' => $site->nome,
            'url' => $inicio($endereco->slug, $idioma),
            'endereco' => $inicio($site->endereco->slug, $idioma),
            'idioma' => $idioma,
            'idiomas' => $ativos ? array_map(fn ($i) => [
                'codigo' => $i,
                'nome' => Idiomas::nome($i),
                'url' => $inicio($endereco->slug, $i),
                'atual' => $i === $idioma,
            ], [Idiomas::PADRAO, ...$ativos]) : [],
        ];
    }

    /**
     * Foto que abre a página inicial, seja ela qual for. Fica de fora se a pessoa já a pôs no texto da página,
     * para não aparecer duas vezes em quem já tinha montado a página inicial com ela.
     */
    private function retrato(Site $site, ?Pagina $atual, bool $inicial): ?Imagem
    {
        $foto = $site->foto;
        if (! $foto || ! $inicial) {
            return null;
        }

        return str_contains((string) $atual?->conteudo, route('imagens.show', $foto, false)) ? null : $foto;
    }

    /** O que toda página do site usa (site/layout.blade.php) */
    private function comum(Site $site, Pagina|string|null $atual, array $prontas, string $idioma): array
    {
        // a página aberta não se repete no bloco lateral
        $proprias = $site->paginas($idioma)->whereIn('lateral', array_keys(Pagina::LATERAIS))
            ->when($atual instanceof Pagina, fn ($q) => $q->whereKeyNot($atual->id))
            ->get()->map(fn ($p) => ['lado' => $p->lateral, 'ordem' => $p->ordem, 'pagina' => $p]);
        // automáticas em bloco: só as que têm dados (nos outros idiomas, $prontas vem vazio); o resumo leva à página inteira
        $automaticas = collect($site->blocos_prontos ?? [])
            ->filter(fn ($b) => isset($prontas[$b['tipo']]) && $b['tipo'] !== $atual && isset(Pagina::LATERAIS[$b['lado']]))
            ->map(fn ($b) => $b + [
                'titulo' => $prontas[$b['tipo']]['titulo'],
                'url' => $site->endereco ? route('site', [$site->endereco->slug, $prontas[$b['tipo']]['slug']]) : null,
            ]);

        return [
            'site' => $site,
            'idioma' => $idioma,
            // o dono edita as páginas ali mesmo, enquanto tiver vínculo
            'dono' => auth()->check() && auth()->user()->codpes == $site->codpes && Gate::allows('configurar-site'),
            'laterais' => $proprias->concat($automaticas)->sortBy('ordem')->groupBy('lado'),
            'alunoBlocos' => $automaticas->isNotEmpty() ? $site->aluno : null,
        ];
    }

    /**
     * Menu do idioma, escolhido pela pessoa, com o endereço que o visitante usou.
     * $atual: a página aberta ou o tipo da página pronta. Nos outros idiomas, $prontas vem vazio.
     */
    private function montarMenu(Site $site, string $slug, array $prontas, Pagina|string|null $atual, string $idioma): void
    {
        $emPortugues = $idioma === Idiomas::PADRAO;
        $inicio = $emPortugues ? route('site', $slug) : route('site.idioma', [$slug, $idioma]);
        $inicial = $emPortugues ? $site->inicial($prontas) : ($site->paginaInicialEm($idioma) ? MenuItem::PAGINA.':'.$site->paginaInicialEm($idioma)->id : null);
        $url = fn (Pagina|string|null $p) => $p === null || ($p instanceof Pagina ? MenuItem::PAGINA.':'.$p->id : $p) === $inicial
            ? $inicio
            : $inicio.'/'.($p->slug ?? $prontas[$p]['slug']);

        // o tema imprime "text" sem escapar
        $link = fn (MenuItem $i) => match (true) {
            $i->tipo === MenuItem::PAGINA => ['text' => e($i->rotulo()), 'title' => $i->rotulo(), 'url' => $url($i->pagina)],
            isset($prontas[$i->tipo]) => ['text' => e($i->rotulo()), 'title' => $i->rotulo(), 'url' => $url($i->tipo)],
            default => null, // título sem página ou página pronta ainda sem dados
        };

        $porPai = $site->menuItens($idioma)->with('pagina')->get()->groupBy(fn ($i) => $i->pai_id ?? 0);
        $itens = [];
        $urls = [];
        foreach ($porPai->get(0, []) as $item) {
            $proprio = $link($item);
            $subitens = collect($porPai->get($item->id, []))->map($link)->filter()->values()->all();
            array_push($urls, ...array_column(array_filter([$proprio, ...$subitens]), 'url'));
            if ($subitens) {
                // no tema, um item com subitens só abre a lista: a página dele vai como a primeira da lista
                $itens[] = ['text' => e($item->rotulo()), 'title' => $item->rotulo(), 'submenu' => array_values(array_filter([$proprio, ...$subitens]))];
            } elseif ($proprio) {
                $itens[] = $proprio;
            }
        }

        // sem a página inicial no menu, o nome da pessoa faz esse papel
        if (! in_array($inicio, $urls, true)) {
            array_unshift($itens, ['text' => e($site->nome), 'title' => $site->nome, 'url' => $inicio]);
        }

        UspTheme::addMenu('site', $itens);
        UspTheme::activeUrl($url($atual));
    }
}

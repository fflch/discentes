<?php

namespace App\Http\Controllers;

use App\Support\Idiomas;
use Illuminate\Http\Request;

/**
 * Passo a passo do botão "Configurar em outros idiomas". Primeiro a pessoa escolhe um idioma, que fica ligado; depois
 * monta as páginas, o menu, os blocos e a página inicial de cada um. As telas são sempre em português.
 * Foto, endereço e cores são os do site em português; páginas automáticas não existem nos outros idiomas.
 * Grava pelas mesmas rotas do passo a passo em português, com o campo "idioma" (Controller::voltar).
 */
class IdiomasController extends Controller
{
    const PASSOS = [
        'paginas' => 'Suas páginas',
        'menu' => 'Menu',
        'blocos' => 'Blocos laterais',
        'inicial' => 'Página inicial',
        'pronto' => 'Pronto',
    ];

    /** Primeiro passo: quais idiomas */
    public function index(Request $request)
    {
        $site = $request->user()->site();

        return view('configuracoes.idiomas', ['site' => $site, 'idioma' => null, 'atual' => 'idiomas'] + $this->navegacao($site, null, 'idiomas'));
    }

    /** Liga um idioma (na ordem de Idiomas::TODOS) e segue para o passo a passo dele */
    public function ativar(Request $request, string $idioma)
    {
        $site = $request->user()->site();
        $ativos = array_values(array_intersect(array_keys(Idiomas::TODOS), [...$site->idiomasAtivos(), $idioma]));
        $site->update(['idiomas' => $ativos]);

        return redirect()->route('idiomas.assistente', $idioma)->with('alert-success', 'Versão em '.Idiomas::TODOS[$idioma]['pt'].' ligada. Agora, monte as páginas dela.');
    }

    /** Desliga um idioma: a versão sai do ar, mas as páginas dela ficam guardadas para quando for religado */
    public function desativar(Request $request, string $idioma)
    {
        $site = $request->user()->site();
        $ativos = array_values(array_diff($site->idiomasAtivos(), [$idioma]));
        $site->update(['idiomas' => $ativos ?: null]);
        $guardadas = $site->paginas($idioma)->count();

        return redirect()->route('configuracoes.idiomas')->with('alert-success', 'A versão em '.Idiomas::TODOS[$idioma]['pt'].' saiu do ar.'
            .($guardadas ? ' '.($guardadas === 1 ? 'A página dela ficou guardada' : "As {$guardadas} páginas dela ficaram guardadas").' para quando você ligá-la de novo.' : ''));
    }

    public function show(Request $request, string $idioma, string $passo = 'paginas')
    {
        $site = $request->user()->site();
        if (! in_array($idioma, $site->idiomasAtivos(), true)) {
            return redirect()->route('configuracoes.idiomas')->with('alert-warning', 'Ligue o idioma antes de montar as páginas dele.');
        }
        $paginas = $site->paginas($idioma)->get();
        $navegacao = $this->navegacao($site, $idioma, $passo, $paginas->isEmpty());
        if (! isset($navegacao['passos'][$passo])) {
            return redirect()->route('idiomas.assistente', $idioma);
        }
        $inicial = $site->paginaInicialEm($idioma);

        return view('configuracoes.idiomas', [
            'site' => $site,
            'idioma' => $idioma,
            'atual' => $passo,
            'paginas' => $paginas,
            'menuItens' => $site->menuItens($idioma)->with('pagina')->get(),
            'prontas' => [], // páginas automáticas só em português
            'inicialAtual' => $inicial ? 'pagina:'.$inicial->id : '',
            'sugestoes' => array_diff(Idiomas::TODOS[$idioma]['sugestoes'], $paginas->pluck('titulo')->all()),
        ] + $navegacao);
    }

    /**
     * Barra de passos: "Idiomas" e, depois, os passos de um idioma só; um idioma nunca leva a outro. Sem páginas no idioma, não há menu, blocos nem inicial a escolher.
     * Cada passo vira [nome, endereço].
     */
    private function navegacao($site, ?string $idioma, string $atual, bool $semPaginas = false): array
    {
        $passos = ['idiomas' => ['Idiomas', route('configuracoes.idiomas')]];
        if ($idioma) {
            foreach (self::PASSOS as $chave => $nome) {
                if (! ($semPaginas && in_array($chave, ['menu', 'blocos', 'inicial'], true))) {
                    $passos[$chave] = [$nome, route('idiomas.assistente', [$idioma, $chave])];
                }
            }
        }
        $chaves = array_keys($passos);
        $posicao = array_search($atual, $chaves, true);

        return [
            'passos' => $passos,
            'numero' => $posicao === false ? 1 : $posicao + 1,
            'anterior' => $posicao ? $passos[$chaves[$posicao - 1]][1] : null,
            'proximo' => $posicao !== false ? $chaves[$posicao + 1] ?? null : null,
            'proximoUrl' => $posicao !== false && isset($chaves[$posicao + 1]) ? $passos[$chaves[$posicao + 1]][1] : null,
        ];
    }
}

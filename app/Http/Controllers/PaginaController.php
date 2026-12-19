<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaginaRequest;
use App\Models\MenuItem;
use App\Models\Pagina;
use App\Support\Html;
use App\Support\Idiomas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Subpáginas do site da pessoa logada, em qualquer dos idiomas dela. As buscas partem sempre do site dela.
 * O idioma de uma página é escolhido ao criá-la (campo "idioma"; sem ele, português) e não muda depois.
 */
class PaginaController extends Controller
{
    public function create(Request $request)
    {
        $idioma = $request->query('idioma', Idiomas::PADRAO);
        abort_unless($request->user()->site()->temIdioma($idioma), 404);

        return view('configuracoes.pagina', [
            'pagina' => new Pagina(['titulo' => $request->string('titulo')->limit(150, '')->toString(), 'idioma' => $idioma]),
            'noMenu' => true,
        ]);
    }

    public function store(PaginaRequest $request)
    {
        $site = $request->user()->site();
        $idioma = $request->idioma();
        DB::transaction(function () use ($request, $site, $idioma) {
            $pagina = $site->paginas($idioma)->create($this->dados($request) + ['ordem' => $site->paginas($idioma)->max('ordem') + 1]);
            $site->alternarNoMenu(MenuItem::PAGINA, $pagina->id, $request->boolean('no_menu'), $idioma);
        });

        return $this->voltar('Página criada.');
    }

    public function edit(Request $request, int $pagina)
    {
        $pagina = $request->user()->site()->todasAsPaginas()->findOrFail($pagina);

        return view('configuracoes.pagina', ['pagina' => $pagina, 'noMenu' => $pagina->menuItem()->exists()]);
    }

    public function update(PaginaRequest $request, int $pagina)
    {
        $site = $request->user()->site();
        DB::transaction(function () use ($request, $site, $pagina) {
            $pagina = $site->todasAsPaginas()->findOrFail($pagina);
            $pagina->update($this->dados($request));
            $site->alternarNoMenu(MenuItem::PAGINA, $pagina->id, $request->boolean('no_menu'), $pagina->idioma);
        });

        return $this->voltar('Página atualizada.');
    }

    /** Edição em contexto, feita na própria página pública: só o título e o texto */
    public function updateConteudo(Request $request, int $pagina)
    {
        $pagina = $request->user()->site()->todasAsPaginas()->findOrFail($pagina);
        $request->validate([
            'titulo' => 'required|string|max:150',
            'conteudo' => 'nullable|string|max:1000000',
        ], ['titulo.required' => 'Informe o título da página.']);

        $pagina->update(['titulo' => $request->titulo, 'conteudo' => Html::limpar($request->conteudo)]);

        return back()->with('alert-success', 'Página atualizada.');
    }

    public function destroy(Request $request, int $pagina)
    {
        $pagina = $request->user()->site()->todasAsPaginas()->findOrFail($pagina);
        $pagina->delete();
        request()->merge(['idioma' => $pagina->idioma]); // volta para a lista do idioma dela

        return $this->voltar('Página apagada.');
    }

    private function dados(PaginaRequest $request): array
    {
        return [
            'titulo' => $request->titulo,
            'slug' => $request->slug,
            'conteudo' => Html::limpar($request->conteudo),
            'lateral' => $request->lateral,
        ];
    }
}

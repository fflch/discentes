<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaginaRequest;
use App\Models\MenuItem;
use App\Models\Pagina;
use App\Support\Html;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Subpáginas do site da pessoa logada. As buscas partem sempre do site dela. */
class PaginaController extends Controller
{
    public function create(Request $request)
    {
        return view('configuracoes.pagina', [
            'pagina' => new Pagina(['titulo' => $request->string('titulo')->limit(150, '')->toString()]),
            'noMenu' => true,
        ]);
    }

    public function store(PaginaRequest $request)
    {
        $site = $request->user()->site();
        DB::transaction(function () use ($request, $site) {
            $pagina = $site->paginas()->create($this->dados($request) + ['ordem' => $site->paginas()->max('ordem') + 1]);
            $site->alternarNoMenu(MenuItem::PAGINA, $pagina->id, $request->boolean('no_menu'));
        });

        return $this->voltar('Página criada.');
    }

    public function edit(Request $request, int $pagina)
    {
        $pagina = $request->user()->site()->paginas()->findOrFail($pagina);

        return view('configuracoes.pagina', ['pagina' => $pagina, 'noMenu' => $pagina->menuItem()->exists()]);
    }

    public function update(PaginaRequest $request, int $pagina)
    {
        $site = $request->user()->site();
        DB::transaction(function () use ($request, $site, $pagina) {
            $site->paginas()->findOrFail($pagina)->update($this->dados($request));
            $site->alternarNoMenu(MenuItem::PAGINA, $pagina, $request->boolean('no_menu'));
        });

        return $this->voltar('Página atualizada.');
    }

    /** Edição em contexto, feita na própria página pública: só o título e o texto */
    public function updateConteudo(Request $request, int $pagina)
    {
        $pagina = $request->user()->site()->paginas()->findOrFail($pagina);
        $request->validate([
            'titulo' => 'required|string|max:150',
            'conteudo' => 'nullable|string|max:1000000',
        ], ['titulo.required' => 'Informe o título da página.']);

        $pagina->update(['titulo' => $request->titulo, 'conteudo' => Html::limpar($request->conteudo)]);

        return back()->with('alert-success', 'Página atualizada.');
    }

    public function destroy(Request $request, int $pagina)
    {
        $request->user()->site()->paginas()->findOrFail($pagina)->delete();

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

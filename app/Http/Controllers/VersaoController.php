<?php

namespace App\Http\Controllers;

use App\Models\Pagina;
use Illuminate\Http\Request;

/** Histórico das páginas da pessoa logada. */
class VersaoController extends Controller
{
    public function index(Request $request, int $pagina)
    {
        $pagina = $this->pagina($request, $pagina);

        return view('configuracoes.versoes', ['pagina' => $pagina, 'versoes' => $pagina->versoes()->paginate(30)]);
    }

    public function show(Request $request, int $pagina, int $versao)
    {
        $pagina = $this->pagina($request, $pagina);

        return view('configuracoes.versao', ['pagina' => $pagina, 'versao' => $pagina->versoes()->findOrFail($versao)]);
    }

    /** Reverter é gravar de novo o texto antigo: gera outra versão e nada se perde */
    public function reverter(Request $request, int $pagina, int $versao)
    {
        $pagina = $this->pagina($request, $pagina);
        $pagina->update($pagina->versoes()->findOrFail($versao)->only(['titulo', 'conteudo']));

        return redirect()->route('versoes.index', $pagina)->with('alert-success', 'Página revertida.');
    }

    private function pagina(Request $request, int $id): Pagina
    {
        return $request->user()->site()->todasAsPaginas()->findOrFail($id);
    }
}

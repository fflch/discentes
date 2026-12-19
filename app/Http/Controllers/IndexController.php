<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Site;
use App\Support\ExtensaoPorCurso;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;

class IndexController extends Controller
{
    /**
     * Home: só discentes com vínculo ativo (pós ou IC), por ordem alfabética e agrupados pela inicial,
     * sem dizer se é de pós ou de IC. Quem perdeu o vínculo vai para a lista de ex-discentes.
     */
    public function index()
    {
        $sites = $this->sites(comVinculo: true);

        // números da abertura: só quem tem vínculo ativo; quem vira ex-discente sai das contas.
        // As páginas por categoria são as mesmas da lista abaixo, então a soma bate com o total dela.
        $porCategoria = Aluno::comVinculo()->selectRaw('categoria, count(*) as total')->groupBy('categoria')->pluck('total', 'categoria');
        $paginas = $sites->countBy(fn ($s) => $s->aluno->categoria);

        return view('index', [
            'total' => $sites->count(),
            'letras' => $this->porInicial($sites),
            'numeros' => collect(array_keys(Aluno::CATEGORIAS))->mapWithKeys(fn ($c) => [$c => [
                'discentes' => (int) ($porCategoria[$c] ?? 0),
                'paginas' => (int) ($paginas[$c] ?? 0),
            ]]),
            'exDiscentes' => Site::listados()->whereHas('aluno', fn ($q) => $q->semVinculo())->count(),
            // discentes de pós com vínculo que ministram ou ministraram extensão: os mesmos da lista para onde o cartão leva
            'extensao' => ['pessoas' => ExtensaoPorCurso::ministrantes()->count()],
            // discentes com vínculo que fizeram e concluíram com aprovação algum curso de extensão, por categoria
            'fizeramExtensao' => Aluno::comVinculo()->whereHas('extensao', fn ($q) => $q->where('total_concluidos', '>', 0))
                ->selectRaw('categoria, count(*) as total')->groupBy('categoria')->pluck('total', 'categoria'),
        ]);
    }

    /** Sites que continuam no ar depois que o vínculo terminou (curso concluído, IC encerrada) */
    public function exDiscentes()
    {
        $sites = $this->sites(comVinculo: false);
        abort_unless($sites->count(), 404); // a home só mostra o link quando há alguém aqui

        return view('index', [
            'ex' => true,
            'total' => $sites->count(),
            'letras' => $this->porInicial($sites),
        ]);
    }

    private function sites(bool $comVinculo): Collection
    {
        return Site::listados()
            ->whereHas('aluno', fn ($q) => $comVinculo ? $q->comVinculo() : $q->semVinculo())
            ->with(['endereco', 'foto', 'aluno'])->orderBy('nome')->get();
    }

    private function porInicial(Collection $sites)
    {
        return $sites->groupBy(fn ($s) => Str::upper(Str::substr(Str::ascii($s->nome), 0, 1)))->sortKeys();
    }
}

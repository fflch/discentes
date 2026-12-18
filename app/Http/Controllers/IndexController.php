<?php

namespace App\Http\Controllers;

use App\Models\Site;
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

        return view('index', [
            'total' => $sites->count(),
            'letras' => $this->porInicial($sites),
            'exDiscentes' => Site::listados()->whereHas('aluno', fn ($q) => $q->semVinculo())->count(),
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
            ->with(['endereco', 'foto'])->orderBy('nome')->get();
    }

    private function porInicial(Collection $sites)
    {
        return $sites->groupBy(fn ($s) => Str::upper(Str::substr(Str::ascii($s->nome), 0, 1)))->sortKeys();
    }
}

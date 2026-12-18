<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Support\Str;

class IndexController extends Controller
{
    /** Só quem entrou e criou o site aparece, por ordem alfabética e agrupado pela inicial. Sem dizer se é de pós ou de IC. */
    public function index()
    {
        $sites = Site::listados()->with(['endereco', 'foto'])->orderBy('nome')->get();

        return view('index', [
            'total' => $sites->count(),
            'letras' => $sites->groupBy(fn ($s) => Str::upper(Str::substr(Str::ascii($s->nome), 0, 1)))->sortKeys(),
        ]);
    }
}

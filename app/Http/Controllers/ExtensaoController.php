<?php

namespace App\Http\Controllers;

use App\Support\ExtensaoPorCurso;

class ExtensaoController extends Controller
{
    /** Pública: os cursos de extensão que discentes de pós com vínculo ministram ou ministraram, com quem ministrou cada um */
    public function index()
    {
        $cursos = ExtensaoPorCurso::cursos();
        abort_unless($cursos, 404); // a home só mostra o link quando há algum curso

        return view('extensao', [
            'cursos' => $cursos,
            'pessoas' => ExtensaoPorCurso::ministrantes()->count(),
        ]);
    }
}

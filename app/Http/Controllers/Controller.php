<?php

namespace App\Http\Controllers;

use App\Support\Idiomas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

abstract class Controller
{
    /** Abas da tela de configurações (configuracoes/index.blade.php) */
    const ABAS = ['geral', 'paginas', 'arquivos', 'automaticas', 'menu', 'blocos'];

    /**
     * Depois de salvar: volta ao passo a passo, se o formulário veio dele ("passo"), ou às configurações, na aba de onde veio ("aba").
     * Com "idioma" (outro que não o português), volta ao passo a passo daquele idioma; sem passo, à lista de páginas dele.
     */
    protected function voltar(string $mensagem, string $tipo = 'success'): RedirectResponse
    {
        $passo = request('passo');
        $aba = request('aba');
        $idioma = request('idioma');
        $destino = match (true) {
            is_string($idioma) && isset(Idiomas::TODOS[$idioma]) => route('idiomas.assistente', [$idioma, is_string($passo) && isset(IdiomasController::PASSOS[$passo]) ? $passo : 'paginas']),
            is_string($passo) && isset(AssistenteController::PASSOS[$passo]) => route('assistente', $passo),
            default => route('configuracoes').(in_array($aba, self::ABAS, true) ? '#aba-'.$aba : ''),
        };

        return redirect($destino)->with('alert-'.$tipo, $mensagem);
    }

    /** Envio recusado por falta de espaço: o editor manda por AJAX e espera JSON; a aba "Arquivos", por formulário */
    protected function semEspaco(Request $request, string $mensagem): JsonResponse|RedirectResponse
    {
        return $request->expectsJson()
            ? response()->json(['message' => $mensagem, 'errors' => ['arquivo' => [$mensagem]]], 422)
            : $this->voltar($mensagem, 'warning');
    }
}

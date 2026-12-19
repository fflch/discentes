<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Extensao;
use App\Models\Site;
use App\Support\Cota;
use App\Support\Idiomas;
use App\Support\Moderacao;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/** Telas só do admin (gate "admin"). */
class AdminController extends Controller
{
    /** Filtro de cursos de cultura e extensão na lista de alunos: valor de ?extensao= => rótulo */
    const FILTROS_EXTENSAO = ['ministrou' => 'Ministraram extensão', 'concluiu' => 'Concluíram extensão'];

    /** Alunos de pós e de IC com vínculo ativo: os que podem entrar e criar site. Com ?csv=1, baixa a lista. */
    public function alunos(Request $request)
    {
        $categoria = in_array($request->categoria, array_keys(Aluno::CATEGORIAS), true) ? $request->categoria : null;
        $soLattes = $request->boolean('lattes');
        // cursos de cultura e extensão (extensao:sync): quem ministrou ou quem concluiu algum
        $extensao = in_array($request->extensao, array_keys(self::FILTROS_EXTENSAO), true) ? $request->extensao : null;
        // com ou sem página publicada (no ar e na home: Site::listados)
        $pagina = in_array($request->pagina, ['com', 'sem'], true) ? $request->pagina : null;
        $publicados = Site::listados()->pluck('codpes');
        $alunos = Aluno::comVinculo()
            ->when($categoria, fn ($q) => $q->where('categoria', $categoria))
            ->when($soLattes, fn ($q) => $q->whereNotNull('id_lattes'))
            ->when($pagina, fn ($q) => $pagina === 'com' ? $q->whereIn('codpes', $publicados) : $q->whereNotIn('codpes', $publicados))
            ->when($extensao, fn ($q) => $q->whereHas('extensao', fn ($e) => $e->where($extensao === 'ministrou' ? 'total_ministrados' : 'total_concluidos', '>', 0)))
            ->with('extensao:id,aluno_id,total_ministrados,total_concluidos')
            ->withExists('site')
            ->orderBy('nome')
            ->get();

        // página criada: a que está no ar e na home (Site::listados); para as outras, o motivo
        $publicados = $publicados->flip();
        $sites = Site::with('endereco')->whereIn('codpes', $alunos->where('site_exists', true)->pluck('codpes'))->get()->keyBy('codpes');
        foreach ($alunos as $a) {
            $site = $sites[$a->codpes] ?? null;
            $a->pagina = match (true) {
                ! $site => null,
                isset($publicados[$a->codpes]) => 'publicada',
                (bool) $site->sem_pagina => 'Desativada pelo aluno',
                $site->desativado_em !== null || $a->bloqueado_em !== null => 'Desativada pelo admin',
                default => 'Ainda sem conteúdo',
            };
            $a->pagina_url = $a->pagina === 'publicada' && $site->endereco ? route('site', $site->endereco->slug) : null;
        }

        if ($request->boolean('csv')) {
            return $this->csv('alunos-com-vinculo.csv', ['Número USP', 'Nome', 'E-mail', 'Categoria', 'Nível', 'Programa ou projeto', 'Curso de graduação', 'Habilitação', 'Início do vínculo', 'Tem site', 'Página publicada', 'Endereço da página', 'Lattes', 'Lattes atualizado em', 'Cursos de extensão ministrados', 'Cursos de extensão concluídos'],
                $alunos->map(fn ($a) => [$a->codpes, $a->nome, $a->email, $a->categoriaNome(), Aluno::NIVEIS[$a->nivel] ?? '',
                    $a->programa, $a->curso, $a->habilitacao, $a->inicio_vinculo?->format('d/m/Y'), $a->site_exists ? 'sim' : 'não',
                    $a->pagina === 'publicada' ? 'sim' : ($a->pagina ? 'não ('.mb_strtolower($a->pagina).')' : 'não'), $a->pagina_url,
                    $a->id_lattes ? 'http://lattes.cnpq.br/'.$a->id_lattes : '', $a->lattes_atualizado_em?->format('d/m/Y'),
                    $a->extensao->total_ministrados ?? 0, $a->extensao->total_concluidos ?? 0]));
        }

        return view('admin.alunos', [
            'alunos' => $alunos,
            'categoria' => $categoria,
            'soLattes' => $soLattes,
            'extensao' => $extensao,
            'pagina' => $pagina,
            // entre os com vínculo, quantos ministraram e quantos concluíram curso de extensão
            'comExtensao' => Extensao::whereHas('aluno', fn ($q) => $q->comVinculo())
                ->selectRaw('sum(case when total_ministrados > 0 then 1 else 0 end) as ministrou, sum(case when total_concluidos > 0 then 1 else 0 end) as concluiu')
                ->first(),
            'totais' => Aluno::comVinculo()->selectRaw('categoria, count(*) as total')->groupBy('categoria')->pluck('total', 'categoria'),
            'comLattes' => Aluno::comVinculo()->whereNotNull('id_lattes')->selectRaw('categoria, count(*) as total')->groupBy('categoria')->pluck('total', 'categoria'),
        ]);
    }

    /** Todos os sites de alunos; quem mexeu por último vem primeiro */
    /** Sites criados; com ?vinculo=com ou ?vinculo=sem, só os de quem tem ou perdeu o vínculo */
    public function sites(Request $request)
    {
        $vinculo = in_array($request->query('vinculo'), ['com', 'sem'], true) ? $request->query('vinculo') : null;
        $todos = $this->comDetalhes(Site::whereHas('aluno'));
        $sites = match ($vinculo) {
            'com' => $todos->filter(fn ($s) => ! $s->aluno->vinculo_perdido_em),
            // quem perdeu o vínculo há menos tempo primeiro
            'sem' => $todos->filter(fn ($s) => $s->aluno->vinculo_perdido_em)->sortByDesc(fn ($s) => $s->aluno->vinculo_perdido_em),
            default => $todos,
        };

        return view('admin.sites', ['sites' => $sites, 'todos' => $todos, 'vinculo' => $vinculo]);
    }

    /** Sites com páginas em outros idiomas, com as páginas agrupadas por idioma; quem mexeu por último vem primeiro */
    public function idiomas()
    {
        $outros = fn ($q) => $q->where('idioma', '!=', Idiomas::PADRAO);
        $sites = Site::whereHas('aluno')->whereHas('todasAsPaginas', $outros)
            ->with(['aluno', 'endereco', 'foto',
                // a data vem das versões: salvar o menu também muda o updated_at das páginas
                'todasAsPaginas' => fn ($q) => $outros($q->withMax('versoes', 'created_at')->orderBy('idioma')->orderBy('ordem')->orderBy('id'))])
            ->get()
            ->each(fn ($s) => $s->alterado_em = $s->todasAsPaginas->max('versoes_max_created_at') ?? $s->created_at)
            ->sortByDesc('alterado_em');

        return view('admin.idiomas', ['sites' => $sites]);
    }

    /** Espaço em disco: o total e o de cada site, do maior para o menor */
    public function disco()
    {
        $sites = Site::with(['aluno', 'endereco'])
            ->withSum('imagens', 'tamanho')->withSum('arquivos', 'tamanho')
            ->withCount(['imagens', 'arquivos'])
            ->get()
            ->each(fn ($s) => $s->usado = (int) $s->imagens_sum_tamanho + (int) $s->arquivos_sum_tamanho)
            ->sortByDesc('usado');

        return view('admin.disco', [
            'sites' => $sites,
            'total' => Cota::total(),
            'limite' => Cota::limite(),
            'arquivos' => $sites->sum('imagens_count') + $sites->sum('arquivos_count'),
        ]);
    }

    /** Sites desativados e alunos bloqueados, com o motivo */
    public function moderacao()
    {
        return view('admin.moderacao', [
            'sites' => Site::whereNotNull('desativado_em')->with(['aluno', 'endereco', 'foto'])->latest('desativado_em')->get(),
            'alunos' => Aluno::bloqueados()->with('site')->latest('bloqueado_em')->get(),
        ]);
    }

    public function desativarForm(Site $site)
    {
        return view('admin.motivo', [
            'titulo' => 'Desativar o site de '.$site->nome,
            'explica' => 'O site sai do ar e da home, e as imagens e os arquivos deixam de abrir. Nada é apagado: o aluno ainda entra e pode corrigir o conteúdo, e você pode reativar o site quando quiser.',
            'acao' => route('admin.sites.desativar', $site),
            'botao' => 'Desativar o site',
            'email' => $site->aluno?->email,
        ]);
    }

    public function desativar(Request $request, Site $site)
    {
        $motivo = $this->motivo($request);
        $enviado = Moderacao::desativarSite($site, $motivo, (int) $request->user()->codpes);

        return redirect()->route('admin.moderacao')->with('alert-success', "Site de {$site->nome} desativado.".$this->sobreEmail($enviado));
    }

    /** Confirmação: mostra o dono, o vínculo e tudo o que será apagado, em todos os idiomas */
    public function apagarForm(Site $site)
    {
        $site->load(['aluno', 'enderecos', 'todasAsPaginas' => fn ($q) => $q->orderByRaw("idioma <> 'pt'")->orderBy('idioma')->orderBy('ordem')->orderBy('id')])->loadCount(['imagens', 'arquivos']);

        return view('admin.apagar', ['site' => $site, 'usado' => Cota::usado($site)]);
    }

    public function apagar(Request $request, Site $site)
    {
        $request->validate(['confirmacao' => ['required', 'in:'.$site->codpes]],
            ['confirmacao.*' => 'Digite o número USP do aluno ('.$site->codpes.') para confirmar.']);

        $nome = $site->nome;
        $caminhos = $site->imagens()->pluck('caminho')->merge($site->arquivos()->pluck('caminho'))->all();
        DB::transaction(function () use ($site) {
            $site->update(['foto_id' => null, 'pagina_inicial_id' => null]);
            $site->delete(); // o resto sai em cascata: endereços, páginas, versões, menu, imagens e arquivos
        });
        Storage::delete($caminhos);
        Log::info('Site apagado pelo admin', ['codpes' => $site->codpes, 'admin' => $request->user()->codpes, 'arquivos' => count($caminhos)]);

        return redirect()->route('admin.sites')->with('alert-success', "Site de {$nome} apagado, com todas as páginas, imagens e arquivos.");
    }

    public function reativar(Site $site)
    {
        $enviado = Moderacao::reativarSite($site);

        return back()->with('alert-success', "Site de {$site->nome} reativado.".$this->sobreEmail($enviado));
    }

    public function bloquearForm(Aluno $aluno)
    {
        return view('admin.motivo', [
            'titulo' => 'Bloquear '.$aluno->nome,
            'explica' => 'O aluno não consegue mais entrar no portal, mesmo com vínculo, e o site sai do ar, com imagens e arquivos. Nada é apagado, e você pode desbloquear quando quiser.',
            'acao' => route('admin.alunos.bloquear', $aluno),
            'botao' => 'Bloquear o aluno',
            'email' => $aluno->email,
        ]);
    }

    public function bloquear(Request $request, Aluno $aluno)
    {
        $motivo = $this->motivo($request);
        $enviado = Moderacao::bloquear($aluno, $motivo, (int) $request->user()->codpes);

        return redirect()->route('admin.moderacao')->with('alert-success', "{$aluno->nome} foi bloqueado(a).".$this->sobreEmail($enviado));
    }

    public function desbloquear(Aluno $aluno)
    {
        $enviado = Moderacao::desbloquear($aluno);

        return back()->with('alert-success', "{$aluno->nome} foi desbloqueado(a).".$this->sobreEmail($enviado));
    }

    private function motivo(Request $request): string
    {
        return $request->validate(
            ['motivo' => 'required|string|min:10|max:2000'],
            ['motivo.*' => 'Explique o motivo (de 10 a 2000 caracteres): ele vai no e-mail ao aluno.'],
        )['motivo'];
    }

    private function sobreEmail(bool $enviado): string
    {
        return $enviado ? ' O aluno foi avisado por e-mail.' : ' Atenção: não foi possível enviar o e-mail ao aluno (sem e-mail cadastrado ou falha no envio).';
    }

    /** Sites com aluno, endereço, foto, páginas, data da última alteração e espaço usado */
    private function comDetalhes($consulta): Collection
    {
        return $consulta
            ->with(['aluno', 'endereco', 'foto',
                // a data vem das versões: salvar o menu também muda o updated_at das páginas
                // páginas de todos os idiomas: as em português primeiro
                'todasAsPaginas' => fn ($q) => $q->withMax('versoes', 'created_at')->orderByRaw("idioma <> 'pt'")->orderBy('idioma')->orderBy('ordem')->orderBy('id')])
            ->withSum('imagens', 'tamanho')->withSum('arquivos', 'tamanho')
            ->get()
            ->each(function ($s) {
                $s->alterado_em = $s->todasAsPaginas->max('versoes_max_created_at') ?? $s->created_at;
                $s->usado = (int) $s->imagens_sum_tamanho + (int) $s->arquivos_sum_tamanho;
            })
            ->sortByDesc('alterado_em');
    }

    /** CSV com BOM e ponto e vírgula, para abrir direto no Excel */
    private function csv(string $nome, array $cabecalho, Collection $linhas)
    {
        return response()->streamDownload(function () use ($cabecalho, $linhas) {
            $saida = fopen('php://output', 'w');
            fwrite($saida, "\xEF\xBB\xBF");
            fputcsv($saida, $cabecalho, ';');
            foreach ($linhas as $linha) {
                fputcsv($saida, $linha, ';');
            }
            fclose($saida);
        }, $nome, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}

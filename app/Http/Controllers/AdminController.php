<?php

namespace App\Http\Controllers;

use App\Models\Aluno;
use App\Models\Site;
use App\Support\Cota;
use App\Support\Moderacao;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** Telas só do admin (gate "admin"). */
class AdminController extends Controller
{
    /** Alunos de pós e de IC com vínculo ativo: os que podem entrar e criar site. Com ?csv=1, baixa a lista. */
    public function alunos(Request $request)
    {
        $categoria = in_array($request->categoria, array_keys(Aluno::CATEGORIAS), true) ? $request->categoria : null;
        $soLattes = $request->boolean('lattes');
        $alunos = Aluno::comVinculo()
            ->when($categoria, fn ($q) => $q->where('categoria', $categoria))
            ->when($soLattes, fn ($q) => $q->whereNotNull('id_lattes'))
            ->withExists('site')
            ->orderBy('nome')
            ->get();

        if ($request->boolean('csv')) {
            return $this->csv('alunos-com-vinculo.csv', ['Número USP', 'Nome', 'E-mail', 'Categoria', 'Nível', 'Programa ou projeto', 'Início do vínculo', 'Tem site', 'Lattes', 'Lattes atualizado em'],
                $alunos->map(fn ($a) => [$a->codpes, $a->nome, $a->email, $a->categoriaNome(), Aluno::NIVEIS[$a->nivel] ?? '',
                    $a->programa, $a->inicio_vinculo?->format('d/m/Y'), $a->site_exists ? 'sim' : 'não',
                    $a->id_lattes ? 'http://lattes.cnpq.br/'.$a->id_lattes : '', $a->lattes_atualizado_em?->format('d/m/Y')]));
        }

        return view('admin.alunos', [
            'alunos' => $alunos,
            'categoria' => $categoria,
            'soLattes' => $soLattes,
            'totais' => Aluno::comVinculo()->selectRaw('categoria, count(*) as total')->groupBy('categoria')->pluck('total', 'categoria'),
            'comLattes' => Aluno::comVinculo()->whereNotNull('id_lattes')->selectRaw('categoria, count(*) as total')->groupBy('categoria')->pluck('total', 'categoria'),
        ]);
    }

    /** Todos os sites de alunos; quem mexeu por último vem primeiro */
    public function sites()
    {
        return view('admin.sites', ['sites' => $this->comDetalhes(Site::whereHas('aluno'))]);
    }

    /** Sites de quem perdeu o vínculo: continuam no ar, mas a pessoa não entra mais */
    public function semVinculo()
    {
        $sites = $this->comDetalhes(Site::whereHas('aluno', fn ($q) => $q->semVinculo()))
            ->sortByDesc(fn ($s) => $s->aluno->vinculo_perdido_em);

        return view('admin.sem-vinculo', ['sites' => $sites]);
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
                'paginas' => fn ($q) => $q->withMax('versoes', 'created_at')])
            ->withSum('imagens', 'tamanho')->withSum('arquivos', 'tamanho')
            ->get()
            ->each(function ($s) {
                $s->alterado_em = $s->paginas->max('versoes_max_created_at') ?? $s->created_at;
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

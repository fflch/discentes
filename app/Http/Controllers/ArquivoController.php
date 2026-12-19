<?php

namespace App\Http\Controllers;

use App\Models\Arquivo;
use App\Models\Site;
use App\Support\Cota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Arquivos anexados às páginas pelo editor. Guardados e servidos como as imagens (ImagemController). */
class ArquivoController extends Controller
{
    const EXTENSOES = [
        'pdf', 'doc', 'docx', 'odt', 'rtf', 'xls', 'xlsx', 'ods', 'csv', 'ppt', 'pptx', 'odp', 'txt', 'epub', 'zip',
    ];

    /**
     * Imagens e arquivos do site de quem está logado, dos mais novos aos mais antigos, com as páginas em que aparecem.
     * As páginas não guardam a ligação com os anexos: ela é achada no próprio texto, pelo endereço.
     */
    public function index(Request $request)
    {
        $site = $request->user()->site();
        $paginas = $site->todasAsPaginas()->get(['id', 'titulo', 'conteudo']);
        $item = fn ($modelo, string $url, ?string $nome, string $tipo) => [
            'tipo' => $tipo,
            'url' => $url,
            'endereco' => url($url), // completo, para quem quer pôr o link fora do site
            'nome' => $nome,
            'data' => $modelo->created_at?->format('d/m/Y'),
            'tamanho' => Cota::formatar((int) $modelo->tamanho),
            'foto' => $tipo === 'imagem' && $modelo->id === $site->foto_id,
            'paginas' => $paginas->filter(fn ($p) => str_contains((string) $p->conteudo, $url))
                ->map(fn ($p) => ['titulo' => $p->titulo, 'editar' => route('paginas.edit', $p)])->values(),
        ];

        return response()->json([
            ...$site->imagens()->latest()->get()->map(fn ($i) => $item($i, route('imagens.show', $i, false), $i->nome, 'imagem')),
            ...$site->arquivos()->latest()->get()->map(fn ($a) => $item($a, route('arquivos.show', $a, false), $a->nome, 'arquivo')),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate(
            ['arquivo' => 'required|file|max:51200|extensions:'.implode(',', self::EXTENSOES)],
            ['arquivo.*' => 'Envie um arquivo de até 50 MB, em um destes formatos: '.implode(', ', self::EXTENSOES).'.'],
        );

        $site = $request->user()->site();
        $enviado = $request->file('arquivo');
        if (! Cota::cabe($site, (int) $enviado->getSize())) {
            return $this->semEspaco($request, Cota::mensagemCheia($site));
        }
        $caminho = $enviado->store("arquivos/{$site->id}");
        abort_if($caminho === false, 500, 'Não foi possível guardar o arquivo.');
        $arquivo = $site->arquivos()->create([
            'caminho' => $caminho,
            'nome' => Str::limit(pathinfo($enviado->getClientOriginalName(), PATHINFO_FILENAME), 200, '')
                .'.'.Str::lower($enviado->getClientOriginalExtension()),
            'tamanho' => (int) $enviado->getSize(),
        ]);

        // do editor vem por AJAX; da aba "Arquivos", por formulário
        return $request->expectsJson()
            ? response()->json(['url' => route('arquivos.show', $arquivo, false), 'nome' => $arquivo->nome])
            : $this->voltar('Arquivo enviado.');
    }

    /** Só sai se nenhuma página usa o arquivo: apagar quebraria os links */
    public function destroy(Request $request, string $id)
    {
        $site = $request->user()->site();
        $arquivo = $site->arquivos()->findOrFail($id);
        $url = route('arquivos.show', $arquivo, false);
        if ($site->todasAsPaginas()->where('conteudo', 'like', '%'.$url.'%')->exists()) {
            return $this->voltar('Este arquivo está em uma página. Tire-o do texto antes de apagar.', 'warning');
        }
        Storage::delete($arquivo->caminho);
        $arquivo->delete();

        return $this->voltar('Arquivo apagado.');
    }

    /** O pdf abre no navegador; os outros são sempre baixados, para nada ser executado neste domínio */
    public function show(Request $request, Arquivo $arquivo)
    {
        abort_unless(Site::find($arquivo->site_id)?->anexosVisiveisPara($request->user()), 404);
        abort_unless(Storage::exists($arquivo->caminho), 404);
        $pdf = Str::endsWith($arquivo->nome, '.pdf');

        return Storage::response($arquivo->caminho, $arquivo->nome, [
            'Content-Type' => $pdf ? 'application/pdf' : 'application/octet-stream',
            // sem cache longo: se o admin tirar o site do ar, o arquivo tem de sumir também
            'Cache-Control' => 'public, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ], $pdf ? 'inline' : 'attachment');
    }
}

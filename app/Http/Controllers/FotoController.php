<?php

namespace App\Http\Controllers;

use App\Models\Imagem;
use App\Models\Site;
use App\Support\Cota;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Foto da pessoa na lista da home. Vem de um arquivo ou da webcam; nos dois casos o navegador
 * já a envia recortada em um quadrado pequeno (configuracoes/foto.blade.php). Sem foto, aparecem as iniciais.
 */
class FotoController extends Controller
{
    public function update(Request $request)
    {
        $request->validate(
            ['foto' => 'required|file|mimes:jpg,jpeg,png,webp|max:2048|dimensions:ratio=1,max_width=1000'],
            ['foto.*' => 'Não foi possível usar esta foto. Escolha outra ou tire uma nova.'],
        );

        $site = $request->user()->site();
        $tamanho = (int) $request->file('foto')->getSize();
        // a foto anterior sai: o espaço dela conta como livre
        if (! Cota::cabe($site, $tamanho - (int) $site->foto?->tamanho)) {
            return $this->voltar(Cota::mensagemCheia($site), 'warning');
        }
        $caminho = $request->file('foto')->store("imagens/{$site->id}");
        abort_if($caminho === false, 500, 'Não foi possível guardar a foto.');

        $this->trocar($site, $site->imagens()->create(['caminho' => $caminho, 'nome' => 'Foto', 'tamanho' => $tamanho]));

        return $this->voltar('Foto salva.');
    }

    public function destroy(Request $request)
    {
        $this->trocar($request->user()->site(), null);

        return $this->voltar('Sem foto: aparecem as iniciais do seu nome.');
    }

    /** A foto anterior é apagada: ninguém espera que uma foto trocada continue no ar */
    private function trocar(Site $site, ?Imagem $nova): void
    {
        $anterior = $site->foto;
        $site->update(['foto_id' => $nova?->id]);

        if ($anterior) {
            Storage::delete($anterior->caminho);
            $anterior->delete();
        }
    }
}

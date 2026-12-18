<?php

namespace App\Models;

use App\Support\PaginasProntas;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Item do menu de um site. Com pai_id é subitem; só há dois níveis. */
class MenuItem extends Model
{
    /** Página escrita pela pessoa (pagina_id) */
    const PAGINA = 'pagina';

    /** Só um título, que abre os subitens */
    const GRUPO = 'grupo';

    // os outros tipos são as chaves de PaginasProntas::TODAS

    protected $table = 'menu_itens';

    protected $guarded = ['id'];

    public function pagina(): BelongsTo
    {
        return $this->belongsTo(Pagina::class);
    }

    /** Título da página, usado quando a pessoa não escolhe outro nome para o item */
    public function tituloPadrao(): string
    {
        return $this->pagina->titulo ?? PaginasProntas::TODAS[$this->tipo]['titulo'] ?? '';
    }

    public function rotulo(): string
    {
        return $this->titulo ?: $this->tituloPadrao();
    }

    /** Identificação nos formulários: "pagina:12", "lattes", "grupo"... */
    public function alvo(): string
    {
        return $this->tipo === self::PAGINA ? 'pagina:'.$this->pagina_id : $this->tipo;
    }
}

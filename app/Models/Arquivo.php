<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Arquivo anexado a uma página (pdf, Word...). As imagens ficam em Imagem. "tamanho" em bytes. */
class Arquivo extends Model
{
    use HasUuids;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tamanho' => 'integer'];
    }
}

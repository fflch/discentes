<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/** Imagem das páginas ou foto da pessoa. "tamanho" em bytes. */
class Imagem extends Model
{
    use HasUuids;

    protected $table = 'imagens';

    protected $guarded = [];

    protected function casts(): array
    {
        return ['tamanho' => 'integer'];
    }
}

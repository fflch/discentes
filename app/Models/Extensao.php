<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cursos de cultura e extensão de um aluno, copiados do replicado pelo comando extensao:sync:
 * os que ele ministra ou ministrou (ou coordenou) e os que ele fez e concluiu com aprovação.
 * Cada curso: nome, modalidade, a_distancia, inicio, fim ('AAAA-MM-DD') e, nos ministrados, papeis.
 */
class Extensao extends Model
{
    protected $table = 'extensoes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'ministrando' => 'array',
            'ministrados' => 'array',
            'concluidos' => 'array',
            'total_ministrados' => 'integer',
            'total_concluidos' => 'integer',
        ];
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }

    public function temDados(): bool
    {
        return (bool) ($this->ministrando || $this->ministrados || $this->concluidos);
    }
}

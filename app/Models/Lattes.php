<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Informações do currículo Lattes copiadas pelo comando lattes:sync. */
class Lattes extends Model
{
    protected $table = 'lattes';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'atualizado_em' => 'date',
            'formacao' => 'array',
            'estatisticas' => 'array',
            'premios' => 'array',
            'perfil' => 'array',
            'producao' => 'array',
        ];
    }

    public function aluno(): BelongsTo
    {
        return $this->belongsTo(Aluno::class);
    }
}

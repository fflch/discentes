<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cursos de cultura e extensão de um aluno, copiados do replicado pelo comando extensao:sync:
 * os que ele ministra ou ministrou (ou coordenou) e os que ele fez e concluiu com aprovação.
 * Cada curso: nome, modalidade, a_distancia, inicio, fim ('AAAA-MM-DD'), atividade (código do Apolo) e, nos ministrados, papeis e codigo.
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

    /** Página pública da atividade no Apolo; null nos cursos gravados antes do código (até o próximo extensao:sync) */
    public static function linkApolo(array $curso): ?string
    {
        return empty($curso['atividade']) ? null
            : 'https://uspdigital.usp.br/apolo/apoObterAtividade?cod_oferecimentoatv='.(int) $curso['atividade'];
    }

    public function temDados(): bool
    {
        return (bool) ($this->ministrando || $this->ministrados || $this->concluidos);
    }
}

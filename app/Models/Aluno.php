<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Aluno de pós-graduação ou de iniciação científica, copiado do replicado pelo comando alunos:sync.
 * A pessoa é o número USP (codpes): se perde o vínculo e volta com outro, é a mesma linha e o mesmo site.
 * "vinculo_perdido_em" preenchido: não entra mais no sistema, mas o site continua no ar.
 */
class Aluno extends Model
{
    const POS = 'pos';

    const IC = 'ic';

    const CATEGORIAS = [self::POS => 'Pós-graduação', self::IC => 'Iniciação científica'];

    const NIVEIS = ['ME' => 'Mestrado', 'DO' => 'Doutorado', 'DD' => 'Doutorado direto'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'codpes' => 'integer',
            'inicio_vinculo' => 'date',
            'vinculo_perdido_em' => 'datetime',
            'bloqueado_em' => 'datetime',
            'lattes_atualizado_em' => 'date',
        ];
    }

    public function site(): HasOne
    {
        return $this->hasOne(Site::class, 'codpes', 'codpes');
    }

    public function lattes(): HasOne
    {
        return $this->hasOne(Lattes::class);
    }

    /** Cursos de cultura e extensão que ministrou ou concluiu (extensao:sync); sem nenhum, não há linha */
    public function extensao(): HasOne
    {
        return $this->hasOne(Extensao::class);
    }

    /** Com vínculo de pós ou de IC no momento: são os que podem entrar e criar site */
    public function scopeComVinculo(Builder $query): void
    {
        $query->whereNull('vinculo_perdido_em');
    }

    /** Bloqueado pelo admin: não entra mesmo com vínculo */
    public function scopeBloqueados(Builder $query): void
    {
        $query->whereNotNull('bloqueado_em');
    }

    public function scopeSemVinculo(Builder $query): void
    {
        $query->whereNotNull('vinculo_perdido_em');
    }

    /** Com vínculo e sem bloqueio: pode ter e editar a página */
    public function comVinculoAtivo(): bool
    {
        return ! $this->vinculo_perdido_em && ! $this->bloqueado_em;
    }

    /** "Pós-graduação" ou "Iniciação científica" */
    public function categoriaNome(): string
    {
        return self::CATEGORIAS[$this->categoria] ?? $this->categoria;
    }

    /** Ex.: "Doutorado · Antropologia Social" ou "Iniciação científica" */
    public function vinculo(): string
    {
        return $this->categoria === self::POS
            ? implode(' · ', array_filter([self::NIVEIS[$this->nivel] ?? 'Pós-graduação', $this->programa]))
            : 'Iniciação científica';
    }
}

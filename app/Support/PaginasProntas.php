<?php

namespace App\Support;

use App\Models\Site;

/**
 * Páginas de conteúdo automático, copiado do replicado. Vêm todas no menu (Site::booted); a pessoa só escolhe se e onde aparecem.
 * Para alunos só o Lattes faz sentido: orientações, disciplinas e extensão são de docentes.
 * A estrutura continua aqui para acrescentar outras no futuro.
 */
class PaginasProntas
{
    const TODAS = [
        'lattes' => ['titulo' => 'Lattes', 'slug' => 'lattes', 'descricao' => 'Currículo Lattes'],
    ];

    /** @return string[] */
    public static function slugs(): array
    {
        return array_column(self::TODAS, 'slug');
    }

    /**
     * As que o site pode mostrar, no formato de TODAS: precisam já ter sido copiadas do replicado.
     * Se a pessoa já tinha uma página própria com o mesmo endereço, a dela continua valendo.
     */
    public static function disponiveis(Site $site): array
    {
        $aluno = $site->aluno;
        $ocupados = $site->paginas()->whereIn('slug', self::slugs())->pluck('slug')->all();

        return array_filter(self::TODAS, fn ($p, $tipo) => ! in_array($p['slug'], $ocupados, true)
            && match ($tipo) {
                'lattes' => (bool) $aluno?->lattes,
                default => false,
            }, ARRAY_FILTER_USE_BOTH);
    }
}

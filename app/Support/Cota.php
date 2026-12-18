<?php

namespace App\Support;

use App\Models\Arquivo;
use App\Models\Imagem;
use App\Models\Site;

/**
 * Espaço em disco de cada aluno: imagens (inclusive a foto) e arquivos somados.
 * O limite fica em config/discentes.php (DISCENTES_COTA_MB, 200 MB se não for definido).
 */
class Cota
{
    /** Limite de cada site, em bytes */
    public static function limite(): int
    {
        return max(1, (int) config('discentes.cota_mb')) * 1024 * 1024;
    }

    /** Bytes já usados pelo site */
    public static function usado(Site $site): int
    {
        return (int) $site->imagens()->sum('tamanho') + (int) $site->arquivos()->sum('tamanho');
    }

    public static function livre(Site $site): int
    {
        return max(0, self::limite() - self::usado($site));
    }

    /** Cabe mais um arquivo deste tamanho? */
    public static function cabe(Site $site, int $bytes): bool
    {
        return $bytes <= self::livre($site);
    }

    /** Mensagem para quem passou do limite */
    public static function mensagemCheia(Site $site): string
    {
        return 'Não há espaço: você já usou '.self::formatar(self::usado($site)).' de '.self::formatar(self::limite())
            .'. Apague imagens ou arquivos que não usa mais, na aba "Arquivos".';
    }

    /** Soma de todos os sites, para o admin */
    public static function total(): int
    {
        return (int) Imagem::sum('tamanho') + (int) Arquivo::sum('tamanho');
    }

    /** 1536 => "1,5 KB" */
    public static function formatar(int $bytes): string
    {
        $unidades = ['bytes', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $valor = (float) $bytes;
        while ($valor >= 1024 && $i < count($unidades) - 1) {
            $valor /= 1024;
            $i++;
        }

        return $i === 0 ? $bytes.' bytes' : number_format($valor, $valor < 10 ? 1 : 0, ',', '.').' '.$unidades[$i];
    }
}

<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/** Regras dos endereços dos sites (/fulano). */
class Slug
{
    const FORMATO = '/^[a-z0-9]([a-z0-9._-]*[a-z0-9])?$/';

    /** Nomes guardados para uso futuro do sistema, além das rotas que já existem */
    const RESERVADOS = [
        'admin', 'api', 'app', 'assets', 'build', 'css', 'alunos', 'discentes', 'docentes', 'egressos', 'ex-alunos', 'ex-discentes', 'fonts', 'home',
        'images', 'img', 'index', 'js', 'logs', 'sites', 'static', 'storage', 'sitemap.xml', 'vendor',
    ];

    /** fulano@usp.br => fulano; outros domínios => null (só no @usp.br o nome é único) */
    public static function doEmail(?string $email): ?string
    {
        $email = Str::lower(trim((string) $email));
        if (! Str::endsWith($email, '@usp.br')) {
            return null;
        }
        $slug = Str::before($email, '@');

        return preg_match(self::FORMATO, $slug) && strlen($slug) <= 60 ? $slug : null;
    }

    /** É a primeira parte de alguma rota do sistema ou um arquivo/pasta de public/? */
    public static function reservado(string $slug): bool
    {
        if (in_array($slug, self::RESERVADOS, true) || file_exists(public_path($slug))) {
            return true;
        }

        foreach (Route::getRoutes() as $rota) {
            if (Str::lower(Str::before($rota->uri(), '/')) === $slug) {
                return true;
            }
        }

        return false;
    }
}

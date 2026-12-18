<?php

namespace App\Support;

use App\Mail\AvisoModeracao;
use App\Models\Aluno;
use App\Models\Site;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Ações do admin sobre alunos e sites, por descumprimento das regras do portal. Nada é apagado.
 * Cada uma avisa o aluno por e-mail; devolve false se o e-mail não pôde ser enviado (a ação vale mesmo assim).
 */
class Moderacao
{
    /** Site fora do ar, inclusive imagens e arquivos. O aluno ainda entra e pode corrigir. */
    public static function desativarSite(Site $site, string $motivo, int $admin): bool
    {
        $site->update(['desativado_em' => now(), 'desativado_motivo' => $motivo, 'desativado_por' => $admin]);

        return self::avisar($site->aluno, 'desativacao', $motivo, $site->nome);
    }

    public static function reativarSite(Site $site): bool
    {
        $site->update(['desativado_em' => null, 'desativado_motivo' => null, 'desativado_por' => null]);

        return self::avisar($site->aluno, 'reativacao', null, $site->nome);
    }

    /** O aluno não entra mais, mesmo com vínculo, e o site sai do ar */
    public static function bloquear(Aluno $aluno, string $motivo, int $admin): bool
    {
        $aluno->update(['bloqueado_em' => now(), 'bloqueado_motivo' => $motivo, 'bloqueado_por' => $admin]);

        return self::avisar($aluno, 'bloqueio', $motivo);
    }

    public static function desbloquear(Aluno $aluno): bool
    {
        $aluno->update(['bloqueado_em' => null, 'bloqueado_motivo' => null, 'bloqueado_por' => null]);

        return self::avisar($aluno, 'desbloqueio');
    }

    private static function avisar(?Aluno $aluno, string $tipo, ?string $motivo = null, ?string $nome = null): bool
    {
        if (! $aluno?->email) {
            return false;
        }
        try {
            Mail::to($aluno->email)->send(new AvisoModeracao($tipo, $nome ?? $aluno->nome, $motivo));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}

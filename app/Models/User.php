<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Uspdev\SenhaunicaSocialite\Traits\HasSenhaunica;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use HasRoles;
    use HasSenhaunica;

    /**
     * Quem pode usar o sistema: alunos com vínculo ativo de pós-graduação ou de iniciação científica, e admins.
     * Quem perdeu o vínculo não entra mais (o site continua no ar); se voltar com um vínculo novo, entra de novo.
     * Quem foi bloqueado pelo admin não entra, com ou sem vínculo.
     */
    public static function autorizado(int|string|null $codpes): bool
    {
        return $codpes && (Aluno::comVinculo()->whereNull('bloqueado_em')->where('codpes', $codpes)->exists() || self::ehAdmin($codpes));
    }

    /** Admin do .env (SENHAUNICA_ADMINS) ou promovido na tela de usuários. */
    public static function ehAdmin(int|string $codpes): bool
    {
        return in_array((string) $codpes, config('senhaunica.admins'), true)
            || self::where('codpes', $codpes)->whereHas('permissions', fn ($q) => $q
                ->where('name', 'admin')->where('guard_name', self::$hierarquiaNs))->exists();
    }

    /**
     * Substitui a checagem da trait HasSenhaunica, usada no login quando onlyLocalUsers = true:
     * quem não é aluno de pós ou de IC com vínculo, nem admin, não consegue entrar, mesmo que já tenha entrado antes.
     */
    public static function verificaUsuarioLocal($codpes)
    {
        return self::autorizado($codpes);
    }

    /** Cadastro do aluno (o vínculo atual ou o último); null para o admin que não é aluno */
    public function aluno(): ?Aluno
    {
        return Aluno::where('codpes', $this->codpes)->first();
    }

    /**
     * Site da pessoa logada, criado no primeiro acesso às configurações. É pelo número USP:
     * quem volta com outro vínculo encontra o mesmo site.
     */
    public function site(): Site
    {
        $aluno = $this->aluno();
        $site = Site::firstOrCreate(['codpes' => $this->codpes], ['nome' => $aluno->nome ?? $this->name]);
        if ($site->wasRecentlyCreated) {
            $site->definirEnderecoPadrao($aluno->email ?? $this->email);
        }

        return $site;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}

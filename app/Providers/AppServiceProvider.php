<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Alunos de pós e de IC com vínculo, e admins, administram o próprio site. Conferido a cada acesso, e não só no login:
        // quem perde o vínculo sai na hora, mesmo com a sessão aberta.
        Gate::define('configurar-site', fn (User $user) => User::autorizado($user->codpes));
        // Só para mostrar os atalhos "Configurar minha página": o admin que não é aluno com vínculo não tem página
        Gate::define('ter-pagina', fn (User $user) => (bool) $user->aluno()?->comVinculoAtivo());
    }
}

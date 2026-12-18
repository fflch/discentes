<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Moderação pelo admin, por descumprimento das regras (por exemplo, conteúdo sem relação com a universidade
 * ou com a vida acadêmica). Nada é apagado: só deixa de aparecer.
 */
return new class extends Migration
{
    public function up(): void
    {
        // Site desativado: fora do ar, fora da home, imagens e arquivos sem acesso público. O aluno ainda entra e pode corrigir.
        Schema::table('sites', function (Blueprint $table) {
            $table->timestamp('desativado_em')->nullable()->index();
            $table->text('desativado_motivo')->nullable();
            $table->unsignedInteger('desativado_por')->nullable(); // codpes do admin
        });

        // Aluno bloqueado: não entra mais no sistema e o site sai do ar, mesmo com vínculo
        Schema::table('alunos', function (Blueprint $table) {
            $table->timestamp('bloqueado_em')->nullable()->index();
            $table->text('bloqueado_motivo')->nullable();
            $table->unsignedInteger('bloqueado_por')->nullable(); // codpes do admin
        });
    }

    public function down(): void
    {
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn(['desativado_em', 'desativado_motivo', 'desativado_por']));
        Schema::table('alunos', fn (Blueprint $table) => $table->dropColumn(['bloqueado_em', 'bloqueado_motivo', 'bloqueado_por']));
    }
};

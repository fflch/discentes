<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // o que cada página automática mostra, em que ordem e o que vem fechado:
        // {"lattes": {"ordem": ["resumo", ...], "ocultas": ["projetos"], "fechadas": ["formacao"]}, ...}
        // null, ou página ausente, = tudo aberto, na ordem padrão (PaginasProntas::SECOES): os sites que já existem ficam como estão
        Schema::table('sites', fn (Blueprint $table) => $table->json('secoes_prontas')->nullable());
    }

    public function down(): void
    {
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('secoes_prontas'));
    }
};

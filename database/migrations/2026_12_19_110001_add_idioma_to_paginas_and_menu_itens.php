<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Cada idioma do site tem as próprias páginas, menu, blocos e página inicial, sem ligação com os do português.
     * Tudo o que já existe fica em português ("pt").
     */
    public function up(): void
    {
        Schema::table('paginas', function (Blueprint $table) {
            $table->string('idioma', 5)->default('pt')->after('site_id');
            // o mesmo endereço pode existir em cada idioma: /fulano/pesquisa e /fulano/en/pesquisa
            $table->unique(['site_id', 'idioma', 'slug']);
        });
        // depois de criado o novo: no MariaDB a chave estrangeira de site_id precisa de um índice que comece por ele
        Schema::table('paginas', fn (Blueprint $table) => $table->dropUnique(['site_id', 'slug']));

        Schema::table('menu_itens', fn (Blueprint $table) => $table->string('idioma', 5)->default('pt')->after('site_id'));

        // página inicial de cada outro idioma: {"en": 12}; a do português continua em pagina_inicial_id/pagina_inicial_pronta
        Schema::table('sites', fn (Blueprint $table) => $table->json('paginas_iniciais')->nullable());
    }

    public function down(): void
    {
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('paginas_iniciais'));
        Schema::table('menu_itens', fn (Blueprint $table) => $table->dropColumn('idioma'));
        Schema::table('paginas', fn (Blueprint $table) => $table->unique(['site_id', 'slug']));
        Schema::table('paginas', function (Blueprint $table) {
            $table->dropUnique(['site_id', 'idioma', 'slug']);
            $table->dropColumn('idioma');
        });
    }
};

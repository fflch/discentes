<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * A página "Cursos de extensão" entra no fim do menu dos sites que já existem, como nos sites novos (Site::booted).
     * No menu, uma página automática sem dados não aparece: só quem tem curso de extensão vê o item.
     */
    public function up(): void
    {
        $agora = now();
        foreach (DB::table('sites')->pluck('id') as $site) {
            $jaTem = DB::table('menu_itens')->where('site_id', $site)->where('tipo', 'extensao')->exists();
            if (! $jaTem) {
                DB::table('menu_itens')->insert([
                    'site_id' => $site,
                    'tipo' => 'extensao',
                    'ordem' => (int) DB::table('menu_itens')->where('site_id', $site)->max('ordem') + 1,
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
            }
        }
    }

    public function down(): void
    {
        DB::table('menu_itens')->where('tipo', 'extensao')->delete();
    }
};

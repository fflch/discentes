<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Se o aluno tem currículo Lattes no replicado (DIM_PESSOA_XMLUSP), conferido pelo alunos:sync para todos os alunos,
 * e não só para quem tem site: é o que o admin vê na lista. O conteúdo do currículo continua na tabela lattes (lattes:sync).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->string('id_lattes', 20)->nullable();
            $table->date('lattes_atualizado_em')->nullable(); // última alteração do currículo no Lattes
        });
    }

    public function down(): void
    {
        Schema::table('alunos', fn (Blueprint $table) => $table->dropColumn(['id_lattes', 'lattes_atualizado_em']));
    }
};

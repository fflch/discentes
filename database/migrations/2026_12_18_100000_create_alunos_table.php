<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Alunos de pós-graduação e de iniciação científica, copiados do replicado pelo alunos:sync.
 * A pessoa é identificada pelo número USP (codpes): quem perde o vínculo e volta com outro
 * (um mestre que entra no doutorado, por exemplo) é a mesma linha e recupera o mesmo site.
 * Ninguém é apagado: quem perde o vínculo recebe "vinculo_perdido_em".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('alunos', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('codpes')->unique();
            $table->string('nome');
            $table->string('email')->nullable();
            $table->string('categoria', 3);           // Aluno::POS ou Aluno::IC (o vínculo atual ou o último)
            $table->string('nivel', 2)->nullable();   // pós: ME, DO, DD (doutorado direto)
            $table->string('programa')->nullable();   // pós: área/programa; IC: título do projeto
            $table->date('inicio_vinculo')->nullable();
            $table->timestamp('vinculo_perdido_em')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('alunos');
    }
};

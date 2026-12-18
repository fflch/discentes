<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // O que o site mostra do currículo Lattes, copiado do replicado pelo lattes:sync
        Schema::create('lattes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('id_lattes', 20)->nullable();
            $table->string('orcid')->nullable();
            $table->date('atualizado_em')->nullable(); // última alteração no Lattes
            $table->text('resumo')->nullable();
            $table->json('formacao');
            $table->json('estatisticas');
            $table->json('premios');
            $table->json('perfil')->nullable();   // áreas, idiomas, linhas e projetos de pesquisa
            $table->json('producao')->nullable(); // publicações, eventos, orientações... (LattesProducao::TIPOS)
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lattes');
    }
};

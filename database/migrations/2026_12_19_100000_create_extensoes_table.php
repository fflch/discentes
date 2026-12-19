<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cursos de cultura e extensão de cada aluno, copiados do replicado pelo extensao:sync.
        // Só existe linha para quem tem algum curso; os totais servem ao filtro e à coluna do admin.
        Schema::create('extensoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aluno_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('ministrando');  // edições em andamento que o aluno ministra ou coordena
            $table->json('ministrados');  // edições que já terminaram, que ele ministrou ou coordenou
            $table->json('concluidos');   // cursos que ele fez e em que foi aprovado
            $table->unsignedInteger('total_ministrados')->default(0); // ministrando + ministrados
            $table->unsignedInteger('total_concluidos')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('extensoes');
    }
};

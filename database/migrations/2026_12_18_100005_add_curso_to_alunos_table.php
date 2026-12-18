<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Curso e habilitação de graduação dos alunos de iniciação científica (CURSOGR/HABILITACAOGR no replicado)
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->string('curso')->nullable()->after('programa');
            $table->string('habilitacao')->nullable()->after('curso');
        });
    }

    public function down(): void
    {
        Schema::table('alunos', function (Blueprint $table) {
            $table->dropColumn(['curso', 'habilitacao']);
        });
    }
};

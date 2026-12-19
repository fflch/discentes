<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // idiomas em que a pessoa quer o site, além do português: ["en", "es"] (chaves de App\Support\Idiomas::TODOS)
        // null ou vazio = só português: os sites que já existem ficam como estão
        Schema::table('sites', fn (Blueprint $table) => $table->json('idiomas')->nullable());
    }

    public function down(): void
    {
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('idiomas'));
    }
};

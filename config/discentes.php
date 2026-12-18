<?php

// Regras do portal. Lidas aqui para funcionar também com config:cache.
return [
    // Espaço em disco de cada aluno, somando imagens (inclusive a foto) e arquivos, em MB
    'cota_mb' => (int) env('DISCENTES_COTA_MB', 200),

    // Nome da unidade nas mensagens (home, tela de acesso negado)
    'unidade' => env('DISCENTES_UNIDADE', 'FFLCH'),
];

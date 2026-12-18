<?php

// Conexão com o replicado (uspdev/replicado). Lida aqui para funcionar também com config:cache.
// Só os comandos alunos:sync e lattes:sync usam o replicado; as páginas leem a cópia local.
return [
    'host' => env('REPLICADO_HOST'),
    'port' => env('REPLICADO_PORT'),
    'database' => env('REPLICADO_DATABASE'),
    'username' => env('REPLICADO_USERNAME'),
    'password' => env('REPLICADO_PASSWORD'),
    'codundclg' => (int) env('REPLICADO_CODUNDCLG', 8),
    'sybase' => (bool) env('REPLICADO_SYBASE', true),
    'pathlog' => env('REPLICADO_PATHLOG', storage_path('logs/replicado.log')),
];

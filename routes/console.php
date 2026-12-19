<?php

use Illuminate\Support\Facades\Schedule;

// Atualiza a cópia local dos alunos uma vez por dia, de madrugada.
// Precisa do agendador rodando: serviço "scheduler" do docker-compose ou schedule:run no cron.
Schedule::command('alunos:sync')
    ->dailyAt('03:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/alunos-sync.log'));

// Depois dos alunos, o Lattes de quem tem site (só os currículos que mudaram)
Schedule::command('lattes:sync')
    ->dailyAt('04:00')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/lattes-sync.log'));

// Junto com o Lattes, os cursos de cultura e extensão que os alunos ministraram ou concluíram (todos, em poucos minutos)
Schedule::command('extensao:sync')
    ->dailyAt('04:30')
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/extensao-sync.log'));

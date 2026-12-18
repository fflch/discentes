<?php

namespace App\Support;

use App\Models\Site;

/**
 * Cores prontas que o aluno escolhe para o próprio site. O resto do sistema usa a padrão.
 * Para criar outra, basta acrescentar aqui: os logos são pintados com a cor principal (partials/paleta.blade.php).
 * "cor" e "escura" precisam contrastar com branco, com "fundo" e com "destaque".
 */
class Paleta
{
    const PADRAO = 'fflch';

    const TODAS = [
        'fflch' => ['nome' => 'Azul FFLCH', 'cor' => '#062b6f', 'escura' => '#041f52', 'fundo' => '#f6f4ef', 'destaque' => '#fcb421'],
        'petroleo' => ['nome' => 'Petróleo', 'cor' => '#0f5560', 'escura' => '#0a3d45', 'fundo' => '#eef5f4', 'destaque' => '#f7b978'],
        'floresta' => ['nome' => 'Floresta', 'cor' => '#1f5a41', 'escura' => '#15402e', 'fundo' => '#f1f5ef', 'destaque' => '#efc250'],
        'oliva' => ['nome' => 'Oliva', 'cor' => '#4f5a1b', 'escura' => '#394113', 'fundo' => '#f6f6ec', 'destaque' => '#f0cb78'],
        'terracota' => ['nome' => 'Terracota', 'cor' => '#8f3b1b', 'escura' => '#6b2b13', 'fundo' => '#faf3ed', 'destaque' => '#f6c47c'],
        'vinho' => ['nome' => 'Vinho', 'cor' => '#751d3a', 'escura' => '#54142a', 'fundo' => '#f9f2f2', 'destaque' => '#e5ac4d'],
        'ameixa' => ['nome' => 'Ameixa', 'cor' => '#57296b', 'escura' => '#3e1c4d', 'fundo' => '#f6f2f8', 'destaque' => '#eab04a'],
        'grafite' => ['nome' => 'Grafite', 'cor' => '#2f3437', 'escura' => '#1d2123', 'fundo' => '#f4f4f2', 'destaque' => '#eb9a3c'],
        'marinho' => ['nome' => 'Marinho', 'cor' => '#1b3a5c', 'escura' => '#122a44', 'fundo' => '#f1f4f8', 'destaque' => '#f2a65a'],
        'noite' => ['nome' => 'Noite', 'cor' => '#1f2544', 'escura' => '#141830', 'fundo' => '#f2f3f8', 'destaque' => '#e8a87c'],
        'cobalto' => ['nome' => 'Cobalto', 'cor' => '#1d4ed8', 'escura' => '#1e3a8a', 'fundo' => '#eff4ff', 'destaque' => '#fbbf24'],
        'indigo' => ['nome' => 'Índigo', 'cor' => '#3730a3', 'escura' => '#28237a', 'fundo' => '#f3f2fb', 'destaque' => '#f5c25b'],
        'violeta' => ['nome' => 'Violeta', 'cor' => '#5b3cc4', 'escura' => '#43298f', 'fundo' => '#f4f1fd', 'destaque' => '#f7c873'],
        'magenta' => ['nome' => 'Magenta', 'cor' => '#8e1f6b', 'escura' => '#69164f', 'fundo' => '#fbf1f7', 'destaque' => '#f7c15c'],
        'rubi' => ['nome' => 'Rubi', 'cor' => '#9f1239', 'escura' => '#771029', 'fundo' => '#fdf2f5', 'destaque' => '#f9c74f'],
        'tijolo' => ['nome' => 'Tijolo', 'cor' => '#9b2c2c', 'escura' => '#742020', 'fundo' => '#fbf1ef', 'destaque' => '#f5c06b'],
        'canela' => ['nome' => 'Canela', 'cor' => '#7a4a1f', 'escura' => '#5a3616', 'fundo' => '#faf4ec', 'destaque' => '#f2c879'],
        'ocre' => ['nome' => 'Ocre', 'cor' => '#80560a', 'escura' => '#5e3f07', 'fundo' => '#fbf6ea', 'destaque' => '#f3d27e'],
        'cafe' => ['nome' => 'Café', 'cor' => '#4b3328', 'escura' => '#36241c', 'fundo' => '#f7f3ef', 'destaque' => '#e3a857'],
        'musgo' => ['nome' => 'Musgo', 'cor' => '#3f5a36', 'escura' => '#2d4127', 'fundo' => '#f2f5ee', 'destaque' => '#e9b872'],
        'esmeralda' => ['nome' => 'Esmeralda', 'cor' => '#046c4e', 'escura' => '#034e38', 'fundo' => '#ecf6f1', 'destaque' => '#f6c453'],
        'turquesa' => ['nome' => 'Turquesa', 'cor' => '#0b6b6b', 'escura' => '#084f4f', 'fundo' => '#ecf6f5', 'destaque' => '#fbc29a'],
        'oceano' => ['nome' => 'Oceano', 'cor' => '#075985', 'escura' => '#0c4a6e', 'fundo' => '#eef6fb', 'destaque' => '#fcd34d'],
        'ardosia' => ['nome' => 'Ardósia', 'cor' => '#334e68', 'escura' => '#243b53', 'fundo' => '#f0f4f8', 'destaque' => '#f0b429'],
    ];

    /** Cores do site do aluno ou, nas telas de configuração, do site de quem está logado */
    public static function atual(?Site $site): array
    {
        if (! $site && request()->is('configuracoes*')) {
            $site = request()->user()?->site();
        }

        return self::TODAS[$site?->paleta] ?? self::TODAS[self::PADRAO];
    }
}

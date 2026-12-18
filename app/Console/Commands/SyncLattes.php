<?php

namespace App\Console\Commands;

use App\Models\Aluno;
use App\Models\Lattes;
use App\Services\ReplicadoLattes;
use App\Support\LattesXml;
use Illuminate\Console\Command;

class SyncLattes extends Command
{
    protected $signature = 'lattes:sync {--todos : baixa de novo todos os currículos, mesmo os que não mudaram}';

    protected $description = 'Copia do replicado o Lattes de quem tem site (só os currículos que mudaram)';

    public function handle(ReplicadoLattes $replicado): int
    {
        // Só de quem já entrou e tem site: são poucos perto de todos os alunos, e o Lattes só aparece no site.
        // Quem perdeu o vínculo continua: o site segue no ar.
        $alunos = Aluno::whereHas('site')->pluck('id', 'codpes');
        if ($alunos->isEmpty()) {
            $this->info('Nenhum aluno com site ainda. Nada a fazer.');

            return self::SUCCESS;
        }

        $datas = $replicado->datas($alunos->keys()->all());
        $locais = Lattes::get(['aluno_id', 'atualizado_em'])->keyBy('aluno_id');
        // copiados por uma versão anterior da extração: baixa de novo mesmo que o currículo não tenha mudado
        $emDia = Lattes::whereNotNull('producao')->where('perfil->versao', LattesXml::VERSAO)->pluck('aluno_id', 'aluno_id');
        $pendentes = array_filter($datas, function ($d, $codpes) use ($alunos, $locais, $emDia) {
            $local = $locais->get($alunos[$codpes]);

            return $this->option('todos') || ! $local || ! $emDia->has($alunos[$codpes])
                || $local->atualizado_em?->toDateString() !== $d['data'];
        }, ARRAY_FILTER_USE_BOTH);
        $this->info($alunos->count().' alunos com site, '.count($datas).' com Lattes, '.count($pendentes).' para atualizar.');

        // Grava um por um: se a conexão cair, a próxima execução continua de onde parou
        $falhas = 0;
        foreach ($pendentes as $codpes => $d) {
            $xml = $replicado->xml($d['id']);
            if (! $xml) {
                $this->warn("Lattes {$d['id']}: arquivo ilegível, mantida a cópia anterior.");
                $falhas++;

                continue;
            }
            Lattes::updateOrCreate(['aluno_id' => $alunos[$codpes]],
                ['id_lattes' => $d['id'], 'atualizado_em' => $d['data']] + LattesXml::extrair($xml));
        }

        $this->info('OK: '.(count($pendentes) - $falhas)." atualizados, {$falhas} com falha.");

        return self::SUCCESS;
    }
}

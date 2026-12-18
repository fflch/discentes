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

    protected $description = 'Copia do replicado o Lattes dos alunos com vínculo e de quem tem site (só os currículos que mudaram)';

    public function handle(ReplicadoLattes $replicado): int
    {
        // Todos os alunos com vínculo, para a página do Lattes já estar pronta no primeiro acesso.
        // Quem tem Lattes e a data da última alteração vêm do alunos:sync (alunos.id_lattes), sem nova consulta.
        // Quem perdeu o vínculo, só se tiver site (o site segue no ar); para esses, o replicado é consultado aqui.
        $comVinculo = Aluno::comVinculo()->whereNotNull('id_lattes')->get(['id', 'codpes', 'id_lattes', 'lattes_atualizado_em']);
        $semVinculo = Aluno::semVinculo()->whereHas('site')->pluck('id', 'codpes');
        $alunos = $comVinculo->pluck('id', 'codpes')->union($semVinculo);
        if ($alunos->isEmpty()) {
            $this->info('Nenhum aluno com Lattes. Rode antes o alunos:sync.');

            return self::SUCCESS;
        }

        $datas = $comVinculo->mapWithKeys(fn ($a) => [$a->codpes => ['id' => $a->id_lattes, 'data' => $a->lattes_atualizado_em?->toDateString()]])->all()
            + ($semVinculo->isNotEmpty() ? $replicado->datas($semVinculo->keys()->all()) : []);
        $locais = Lattes::get(['aluno_id', 'atualizado_em'])->keyBy('aluno_id');
        // copiados por uma versão anterior da extração: baixa de novo mesmo que o currículo não tenha mudado
        $emDia = Lattes::whereNotNull('producao')->where('perfil->versao', LattesXml::VERSAO)->pluck('aluno_id', 'aluno_id');
        $pendentes = array_filter($datas, function ($d, $codpes) use ($alunos, $locais, $emDia) {
            $local = $locais->get($alunos[$codpes]);

            return $this->option('todos') || ! $local || ! $emDia->has($alunos[$codpes])
                || $local->atualizado_em?->toDateString() !== $d['data'];
        }, ARRAY_FILTER_USE_BOTH);
        $this->info(count($datas).' alunos com Lattes, '.count($pendentes).' para atualizar.');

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

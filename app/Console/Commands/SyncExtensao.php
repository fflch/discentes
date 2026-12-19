<?php

namespace App\Console\Commands;

use App\Models\Aluno;
use App\Models\Extensao;
use App\Services\ReplicadoExtensao;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class SyncExtensao extends Command
{
    protected $signature = 'extensao:sync';

    protected $description = 'Copia do replicado os cursos de cultura e extensão que os alunos ministraram ou concluíram com aprovação';

    public function handle(ReplicadoExtensao $replicado): int
    {
        // Os mesmos alunos do lattes:sync: todos com vínculo, para a página já estar pronta no primeiro acesso,
        // e quem perdeu o vínculo mas tem site (o site segue no ar)
        $alunos = Aluno::comVinculo()->pluck('id', 'codpes')
            ->union(Aluno::semVinculo()->whereHas('site')->pluck('id', 'codpes'));
        if ($alunos->isEmpty()) {
            $this->info('Nenhum aluno na base local. Rode antes o alunos:sync.');

            return self::SUCCESS;
        }
        $codpes = $alunos->keys()->all();

        try {
            $this->info('Consultando quem ministrou cursos de extensão...');
            $ministrados = $replicado->ministrados($codpes);
            $this->info('Consultando quem concluiu cursos de extensão...');
            $concluidos = $replicado->concluidos($codpes);
        } catch (Throwable $e) {
            // sem resposta completa, ninguém perde os cursos que já estavam gravados
            $this->error($e->getMessage().' Nada foi alterado.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($alunos, $ministrados, $concluidos) {
            foreach ($alunos as $codpes => $id) {
                $m = $ministrados[$codpes] ?? ['ministrando' => [], 'ministrados' => []];
                $c = $concluidos[$codpes] ?? [];
                if (! $m['ministrando'] && ! $m['ministrados'] && ! $c) {
                    Extensao::where('aluno_id', $id)->delete();

                    continue;
                }
                Extensao::updateOrCreate(['aluno_id' => $id], [
                    'ministrando' => $m['ministrando'],
                    'ministrados' => $m['ministrados'],
                    'concluidos' => $c,
                    'total_ministrados' => count($m['ministrando']) + count($m['ministrados']),
                    'total_concluidos' => count($c),
                ]);
            }
        });

        $this->info(sprintf('OK: %d alunos ministraram cursos de extensão e %d concluíram algum.',
            Extensao::where('total_ministrados', '>', 0)->count(), Extensao::where('total_concluidos', '>', 0)->count()));

        return self::SUCCESS;
    }
}

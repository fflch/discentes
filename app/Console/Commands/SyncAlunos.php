<?php

namespace App\Console\Commands;

use App\Models\Aluno;
use App\Models\Site;
use App\Services\ReplicadoAlunos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncAlunos extends Command
{
    protected $signature = 'alunos:sync';

    protected $description = 'Copia do replicado os alunos de pós-graduação e de iniciação científica e marca quem perdeu o vínculo';

    public function handle(ReplicadoAlunos $replicado): int
    {
        $this->info('Consultando os alunos de pós-graduação...');
        $pos = $replicado->pos();
        $this->info('Consultando os projetos de iniciação científica...');
        $ic = $replicado->ic();

        // Sem um dos dois grupos a consulta veio incompleta: ninguém perde o vínculo nesse caso
        if (! $pos || ! $ic) {
            $this->error('O replicado não retornou alunos de pós-graduação e de iniciação científica. Nada foi alterado.');

            return self::FAILURE;
        }

        $alunos = $this->juntar($pos, $ic);

        $this->info('Consultando os e-mails...');
        $emails = $replicado->emails(array_keys($alunos));

        $this->info('Conferindo quem tem currículo Lattes...');
        $lattes = $replicado->datas(array_keys($alunos));

        DB::transaction(function () use ($alunos, $emails, $lattes) {
            foreach ($alunos as $codpes => $a) {
                $aluno = Aluno::updateOrCreate(['codpes' => $codpes], [
                    'nome' => trim($a['nome']),
                    'email' => $emails[$codpes] ?? $a['email'],
                    'categoria' => $a['categoria'],
                    'nivel' => $a['nivel'],
                    'programa' => $a['programa'],
                    'curso' => $a['curso'],
                    'habilitacao' => $a['habilitacao'],
                    'inicio_vinculo' => $a['inicio'],
                    'vinculo_perdido_em' => null, // quem volta com um vínculo novo recupera o acesso ao mesmo site
                ] + ($lattes ? [ // sem nenhum Lattes na resposta, a consulta falhou: fica o que já estava gravado
                    'id_lattes' => $lattes[$codpes]['id'] ?? null,
                    'lattes_atualizado_em' => $lattes[$codpes]['data'] ?? null,
                ] : []));

                // o site só existe depois do primeiro acesso; aqui só acompanha o nome e o e-mail
                if ($site = Site::where('codpes', $codpes)->first()) {
                    $site->update(['nome' => $aluno->nome]);
                    if (! $site->definirEnderecoPadrao($aluno->email)) {
                        $this->warn("{$aluno->nome}: o endereço do e-mail {$aluno->email} já está em uso ou é reservado.");
                    }
                }
            }

            Aluno::comVinculo()->whereNotIn('codpes', array_keys($alunos))->update(['vinculo_perdido_em' => now()]);
        });

        $this->info(sprintf('OK: %d de pós-graduação, %d de iniciação científica (%d com Lattes), %d sem vínculo no banco local.',
            Aluno::comVinculo()->where('categoria', Aluno::POS)->count(),
            Aluno::comVinculo()->where('categoria', Aluno::IC)->count(),
            Aluno::comVinculo()->whereNotNull('id_lattes')->count(),
            Aluno::semVinculo()->count()));

        return self::SUCCESS;
    }

    /**
     * Uma linha por pessoa. Quem é de pós e de IC ao mesmo tempo fica como pós.
     * Na IC, com mais de um projeto ativo, vale o início do mais antigo e o título do mais recente.
     *
     * @return array<int, array{nome: string, email: ?string, categoria: string, nivel: ?string, programa: ?string, curso: ?string, habilitacao: ?string, inicio: ?string}>
     */
    private function juntar(array $pos, array $ic): array
    {
        $alunos = [];
        usort($ic, fn ($a, $b) => strcmp((string) $a['inicio'], (string) $b['inicio']));
        foreach ($ic as $l) {
            $codpes = (int) $l['codpes'];
            $alunos[$codpes] = [
                'nome' => $l['nompes'],
                'email' => null,
                'categoria' => Aluno::IC,
                'nivel' => null,
                'programa' => trim((string) $l['titprj']) ?: null,
                'curso' => trim((string) ($l['nomcur'] ?? '')) ?: null,
                'habilitacao' => self::habilitacao($l),
                'inicio' => $alunos[$codpes]['inicio'] ?? $l['inicio'],
            ];
        }
        foreach ($pos as $l) {
            $email = strtolower(trim((string) $l['codema']));
            $alunos[(int) $l['codpes']] = [
                'nome' => $l['nompes'],
                'email' => $email ?: null,
                'categoria' => Aluno::POS,
                'nivel' => trim((string) $l['nivpgm']) ?: null,
                'programa' => trim((string) $l['nomare']) ?: null,
                'curso' => null,
                'habilitacao' => null,
                'inicio' => $l['inicio'],
            ];
        }

        return $alunos;
    }

    /** Ex.: "Bacharelado em Português (noturno)" */
    private static function habilitacao(array $l): ?string
    {
        $nome = trim((string) ($l['nomhab'] ?? ''));
        $periodo = mb_strtolower(trim((string) ($l['perhab'] ?? '')));

        return $nome === '' ? null : $nome.($periodo !== '' ? " ({$periodo})" : '');
    }
}

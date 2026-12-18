<?php

namespace App\Support;

use App\Models\Aluno;
use App\Models\Lattes;
use App\Models\Site;
use Illuminate\Support\Str;
use SimpleXMLElement;

/** Palavras-chave e coautores mais frequentes no Lattes, para as nuvens da página do currículo */
class LattesNuvens
{
    const PALAVRAS = 60;

    const COAUTORES = 50;

    /** @return array{palavras: array<array{texto: string, n: int}>, coautores: array<array{nome: string, n: int, id: ?string}>} */
    public static function extrair(SimpleXMLElement $xml): array
    {
        return ['palavras' => self::palavras($xml), 'coautores' => self::coautores($xml)];
    }

    /**
     * Da produção, da formação, das orientações e das linhas de pesquisa. Ficam de fora bancas e eventos
     * de que só participou (DADOS-COMPLEMENTARES): as palavras ali são do trabalho de outra pessoa.
     */
    private static function palavras(SimpleXMLElement $xml): array
    {
        $grupos = [];
        foreach ($xml->xpath('//PALAVRAS-CHAVE[not(ancestor::DADOS-COMPLEMENTARES)]') as $no) {
            // a mesma palavra repetida num trabalho conta uma vez
            $doTrabalho = [];
            foreach ($no->attributes() as $valor) {
                $texto = trim(preg_replace('/\s+/u', ' ', LattesProducao::texto($valor)), " \t.,;:\"'“”");
                if (mb_strlen($texto) >= 2 && mb_strlen($texto) <= 60) {
                    $doTrabalho[self::chave($texto)] = $texto;
                }
            }
            foreach ($doTrabalho as $chave => $texto) {
                $grupos[$chave][] = $texto;
            }
        }

        return self::maiores($grupos, self::PALAVRAS, fn (array $formas) => ['texto' => self::forma($formas)]);
    }

    /** De quem mais escreveu junto. Agrupa pelo nome, que vem igual em quase todos os registros; o número do Lattes só serve para o link */
    private static function coautores(SimpleXMLElement $xml): array
    {
        $proprio = (string) $xml['NUMERO-IDENTIFICADOR'];
        $geral = $xml->{'DADOS-GERAIS'};
        $meusNomes = array_map(self::chave(...), array_filter(array_merge(
            [LattesProducao::texto($geral['NOME-COMPLETO'])],
            explode(';', LattesProducao::texto($geral['NOME-EM-CITACOES-BIBLIOGRAFICAS'])),
        ), fn ($n) => trim($n) !== ''));

        $grupos = $ids = [];
        foreach ($xml->xpath('//*[AUTORES]') as $trabalho) {
            $doTrabalho = [];
            foreach ($trabalho->{'AUTORES'} as $autor) {
                $id = preg_replace('/\D/', '', (string) $autor['NRO-ID-CNPQ']);
                $nome = self::nome(LattesProducao::texto($autor['NOME-COMPLETO-DO-AUTOR']));
                $citacao = trim(Str::before(LattesProducao::texto($autor['NOME-PARA-CITACAO']), ';'));
                if (($proprio !== '' && $id === $proprio) || in_array(self::chave($nome), $meusNomes, true)
                    || in_array(self::chave($citacao), $meusNomes, true)) {
                    continue;
                }
                // "et al.", "e outros", iniciais soltas
                if (mb_strlen($nome) < 4 || ! preg_match('/\p{L}{2}/u', $nome) || preg_match('/^(et\.? ?al|e outros|and others)/iu', $nome)) {
                    continue;
                }
                $chave = self::chave($nome);
                $doTrabalho[$chave] = $nome;
                if (strlen($id) === 16) {
                    $ids[$chave] = $id;
                }
            }
            foreach ($doTrabalho as $chave => $nome) {
                $grupos[$chave][] = $nome;
            }
        }

        // grafias diferentes com o mesmo número do Lattes são a mesma pessoa
        $porId = [];
        foreach ($ids as $chave => $id) {
            if (isset($porId[$id]) && isset($grupos[$chave])) {
                array_push($grupos[$porId[$id]], ...$grupos[$chave]);
                unset($grupos[$chave]);
            } else {
                $porId[$id] = $chave;
            }
        }

        return self::maiores($grupos, self::COAUTORES, fn (array $formas, string $chave) => [
            'nome' => self::forma($formas, true), 'id' => $ids[$chave] ?? null,
        ]);
    }

    /** Os mais frequentes, do maior para o menor; empate em ordem alfabética */
    private static function maiores(array $grupos, int $limite, callable $montar): array
    {
        $itens = [];
        foreach ($grupos as $chave => $formas) {
            $itens[] = $montar($formas, (string) $chave) + ['n' => count($formas), 'chave' => (string) $chave];
        }
        usort($itens, fn ($a, $b) => [$b['n'], $a['chave']] <=> [$a['n'], $b['chave']]);

        return array_map(fn ($i) => array_diff_key($i, ['chave' => 0]), array_slice($itens, 0, $limite));
    }

    /** "Política Linguística", "politica linguistica" e "POLÍTICA LINGUÍSTICA" são a mesma */
    private static function chave(string $texto): string
    {
        return Str::lower(Str::ascii(trim($texto)));
    }

    /** "Espindola, Isabela Battistello" => "Isabela Battistello Espindola" */
    private static function nome(string $nome): string
    {
        $nome = trim(preg_replace('/\s+/u', ' ', $nome), ' ,;');
        if (substr_count($nome, ',') === 1) {
            [$sobrenome, $prenomes] = array_map('trim', explode(',', $nome));
            $nome = $prenomes !== '' ? $prenomes.' '.$sobrenome : $sobrenome;
        }

        return $nome;
    }

    /** "maria da silva" e "MARIA DA SILVA" => "Maria da Silva" */
    private static function capitalizar(string $nome): string
    {
        return preg_replace_callback('/(?<!\p{L})(Da|De|Do|Das|Dos|E)(?!\p{L})/u', fn ($m) => mb_strtolower($m[0]),
            mb_convert_case(mb_strtolower($nome), MB_CASE_TITLE));
    }

    /** A grafia mais usada; em caixa alta ou toda em minúsculas só se não houver outra */
    private static function forma(array $formas, bool $nome = false): string
    {
        $contagem = array_count_values($formas);
        $ruim = fn (string $f) => self::gritado($f) || ($nome && ! preg_match('/\p{Lu}/u', $f));
        uksort($contagem, fn ($a, $b) => [$ruim($a), -$contagem[$a], $a] <=> [$ruim($b), -$contagem[$b], $b]);
        $forma = (string) array_key_first($contagem);
        if ($nome) {
            return $ruim($forma) ? self::capitalizar($forma) : $forma;
        }

        // tudo em maiúsculas lê como grito na nuvem; siglas curtas ficam
        return self::gritado($forma) && mb_strlen($forma) > 5 ? mb_strtolower($forma) : $forma;
    }

    private static function gritado(string $texto): bool
    {
        return preg_match('/\p{Ll}/u', $texto) === 0;
    }

    /**
     * Para onde leva cada coautor: o site dele aqui, se for aluno com página no ar, ou o Lattes.
     *
     * @return array<string, string> número do Lattes => endereço
     */
    public static function links(array $coautores): array
    {
        $ids = array_values(array_filter(array_column($coautores, 'id')));
        if (! $ids) {
            return [];
        }
        $links = array_combine($ids, array_map(fn ($id) => 'http://lattes.cnpq.br/'.$id, $ids));

        $alunos = Lattes::whereIn('id_lattes', $ids)->pluck('id_lattes', 'aluno_id');
        $codpes = Aluno::whereIn('id', $alunos->keys())->pluck('id', 'codpes');
        foreach (Site::whereIn('codpes', $codpes->keys())->with('endereco')->get() as $site) {
            if ($site->publicado() && $site->endereco) {
                $links[$alunos[$codpes[$site->codpes]]] = route('site', $site->endereco->slug);
            }
        }

        return $links;
    }
}

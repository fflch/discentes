<?php

namespace Tests\Unit;

use App\Support\LattesProducao;
use App\Support\LattesSeries;
use PHPUnit\Framework\TestCase;

class LattesSeriesTest extends TestCase
{
    private function itens(int ...$anos): array
    {
        return array_map(fn ($a) => ['ano' => (string) $a], $anos);
    }

    public function test_conta_por_ano_e_separa_o_que_esta_fora_do_periodo(): void
    {
        $s = LattesSeries::montar(['Publicações' => [
            'Artigos em periódicos' => $this->itens(2026, 2020, 2020, 2010, 2005, 1909, 2027),
            'Livros' => $this->itens(2020),
            'Textos em jornais e revistas' => $this->itens(2020), // não é produção acadêmica
        ]], 2026);

        $g = $s['graficos']['Artigos, livros e capítulos'];
        $this->assertSame(['Artigos, livros e capítulos'], array_keys($s['graficos']));
        $this->assertSame([2005, 2026, 2], [$s['inicio'], $s['fim'], $s['fora']]);
        $this->assertSame(['total' => 3, 'texto' => '2 artigos · 1 livro'], $g['anos'][2020]);
        $this->assertSame(['total' => 0, 'texto' => 'nenhum registro'], $g['anos'][2019]);
        $this->assertSame([3, 2020, '5 artigos · 1 livro'], [$g['maximo'], $g['pico'], $g['resumo']]);
    }

    public function test_sem_dados_suficientes_nao_ha_graficos(): void
    {
        $this->assertNull(LattesSeries::montar(null, 2026));
        $this->assertNull(LattesSeries::montar(['Publicações' => ['Livros' => $this->itens(2020, 2021, 2021)]], 2026));
    }

    public function test_listas_usadas_existem(): void
    {
        foreach (LattesSeries::GRAFICOS as $listas) {
            foreach ($listas as [$grupo, $lista]) {
                $this->assertArrayHasKey($lista, LattesProducao::TIPOS[$grupo]);
            }
        }
    }
}

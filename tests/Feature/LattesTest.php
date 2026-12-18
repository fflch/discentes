<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Endereco;
use App\Models\Lattes;
use App\Models\Site;
use App\Services\ReplicadoLattes;
use App\Support\LattesXml;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\TestCase;

class LattesTest extends TestCase
{
    use RefreshDatabase;

    private function aluno(): Aluno
    {
        $aluno = Aluno::forceCreate(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'categoria' => Aluno::POS, 'nivel' => 'DO', 'programa' => 'Antropologia Social',
            'id_lattes' => '1', 'lattes_atualizado_em' => '2026-12-04']);
        $site = Site::forceCreate(['codpes' => 1234567, 'nome' => 'Fulana de Tal']);
        Endereco::forceCreate(['slug' => 'fulana', 'site_id' => $site->id, 'padrao' => true]);

        return $aluno;
    }

    /** Linha gravada antes de LattesXml::VERSAO existir: é o que há no banco logo depois do deploy */
    private function copiaAntiga(Aluno $aluno): Lattes
    {
        return Lattes::create([
            'aluno_id' => $aluno->id, 'id_lattes' => '1', 'atualizado_em' => '2026-12-04', 'formacao' => [['titulo' => 'Mestrado', 'curso' => 'Letras', 'instituicao' => 'USP', 'ano' => '2000']],
            'estatisticas' => ['Artigos' => 7], 'premios' => [],
            'perfil' => ['areas' => [], 'idiomas' => [], 'linhas' => [], 'projetos' => [['titulo' => 'P', 'inicio' => '2020', 'fim' => '', 'descricao' => '', 'financiadores' => []]]],
            'producao' => ['Publicações' => ['Trabalhos em eventos' => [['ano' => '2001', 'titulo' => 'T', 'autores' => null, 'detalhe' => '', 'link' => null]]]],
        ]);
    }

    public function test_pagina_abre_com_a_copia_antiga(): void
    {
        $this->copiaAntiga($this->aluno());

        $this->get('/fulana')->assertOk()->assertSee('Artigos')->assertSee('Trabalhos em eventos')->assertSee('Em andamento')
            ->assertSee('Doutorado · Antropologia Social')->assertDontSee('class="retrato"', false);
    }

    public function test_mostra_a_foto_enviada(): void
    {
        $this->copiaAntiga($this->aluno());
        $site = Site::first();
        $foto = $site->imagens()->create(['caminho' => 'imagens/1/foto.jpg']);
        $site->update(['foto_id' => $foto->id]);

        $this->get('/fulana')->assertOk()->assertSee('src="'.route('imagens.show', $foto, false).'" alt="Foto de Fulana de Tal"', false);
    }

    public function test_sync_refaz_copia_de_versao_anterior_uma_vez_so(): void
    {
        $this->copiaAntiga($this->aluno());
        $this->mock(ReplicadoLattes::class, function (MockInterface $m) {
            $m->shouldNotReceive('datas'); // com vínculo: a data já veio do alunos:sync
            $m->shouldReceive('xml')->once()->andReturn(simplexml_load_string('<CURRICULO-VITAE><DADOS-GERAIS/></CURRICULO-VITAE>'));
        });

        $this->artisan('lattes:sync')->assertSuccessful();
        $this->artisan('lattes:sync')->assertSuccessful();
        $this->assertSame(LattesXml::VERSAO, Lattes::first()->perfil['versao']);
    }

    public function test_sync_baixa_alunos_com_vinculo_e_quem_perdeu_o_vinculo_mas_tem_site(): void
    {
        $xml = simplexml_load_string('<CURRICULO-VITAE><DADOS-GERAIS><RESUMO-CV TEXTO-RESUMO-CV-RH="Pesquisa em letras"/></DADOS-GERAIS></CURRICULO-VITAE>');
        // com vínculo e Lattes, sem site: baixa; sem Lattes: nada
        $ativo = Aluno::forceCreate(['codpes' => 1111111, 'nome' => 'Ativo', 'categoria' => Aluno::IC, 'id_lattes' => '11', 'lattes_atualizado_em' => '2026-10-01']);
        Aluno::forceCreate(['codpes' => 2222222, 'nome' => 'Sem Lattes', 'categoria' => Aluno::POS]);
        // sem vínculo: só com site, conferindo a data no replicado
        $exComSite = Aluno::forceCreate(['codpes' => 3333333, 'nome' => 'Ex com site', 'categoria' => Aluno::POS, 'vinculo_perdido_em' => now()]);
        Site::forceCreate(['codpes' => 3333333, 'nome' => 'Ex com site']);
        Aluno::forceCreate(['codpes' => 4444444, 'nome' => 'Ex sem site', 'categoria' => Aluno::POS, 'vinculo_perdido_em' => now(), 'id_lattes' => '44']);

        $this->mock(ReplicadoLattes::class, function (MockInterface $m) use ($xml) {
            $m->shouldReceive('datas')->once()->with([3333333])->andReturn([3333333 => ['id' => '33', 'data' => '2026-09-01']]);
            $m->shouldReceive('xml')->twice()->andReturn($xml);
        });
        $this->artisan('lattes:sync')->assertSuccessful();

        $this->assertEqualsCanonicalizing([$ativo->id, $exComSite->id], Lattes::pluck('aluno_id')->all());
        $this->assertSame('Pesquisa em letras', $ativo->lattes->resumo);
    }
}

<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Endereco;
use App\Models\Extensao;
use App\Models\Lattes;
use App\Models\Site;
use App\Models\User;
use App\Support\PaginasProntas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** O que cada página automática mostra, em que ordem e o que vem fechado (sites.secoes_prontas) */
class SecoesProntasTest extends TestCase
{
    use RefreshDatabase;

    private Site $site;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $aluno = Aluno::forceCreate(['codpes' => 1234567, 'nome' => 'Fulana de Tal', 'categoria' => Aluno::POS, 'nivel' => 'DO', 'programa' => 'Letras',
            'id_lattes' => '1', 'lattes_atualizado_em' => '2026-12-04']);
        $this->site = Site::create(['codpes' => 1234567, 'nome' => 'Fulana de Tal']);
        Endereco::create(['slug' => 'fulana', 'site_id' => $this->site->id, 'padrao' => true]);
        $item = fn ($titulo, $ano) => ['ano' => $ano, 'titulo' => $titulo, 'autores' => null, 'detalhe' => '', 'link' => null];
        Lattes::create([
            'aluno_id' => $aluno->id, 'id_lattes' => '1', 'atualizado_em' => '2026-12-04', 'resumo' => 'Meu resumo',
            'formacao' => [['titulo' => 'Mestrado', 'curso' => 'Letras', 'instituicao' => 'USP', 'ano' => '2000']],
            'estatisticas' => ['Artigos' => 1, 'Participações em bancas' => 1], 'premios' => [['ano' => '2010', 'nome' => 'Prêmio Jabuti']],
            'perfil' => ['versao' => 3, 'areas' => ['Letras'], 'idiomas' => [], 'linhas' => [['titulo' => 'Poesia', 'descricao' => '']],
                'projetos' => [['titulo' => 'Projeto secreto', 'inicio' => '2020', 'fim' => '', 'descricao' => '', 'financiadores' => []]]],
            'producao' => ['Publicações' => ['Artigos em periódicos' => [$item('Artigo A', '2020')]], 'Bancas' => ['Mestrado' => [$item('Banca B', '2022')]]],
        ]);
        $curso = fn ($nome, $fim, $papeis = null) => ['nome' => $nome, 'modalidade' => 'Difusão', 'a_distancia' => false, 'inicio' => '2020-03-01', 'fim' => $fim]
            + ($papeis ? ['papeis' => $papeis] : []);
        Extensao::create([
            'aluno_id' => $aluno->id,
            'ministrando' => [$curso('Grego para iniciantes', '2099-12-01', ['Ministrante'])],
            'ministrados' => [$curso('Latim instrumental', '2024-06-30', ['Ministrante'])],
            'concluidos' => [$curso('Inglês para pós-graduandos', '2022-02-04')],
            'total_ministrados' => 2, 'total_concluidos' => 1,
        ]);
        $this->user = User::forceCreate(['name' => 'Fulana de Tal', 'email' => 'fulana@usp.br', 'password' => 'x', 'codpes' => 1234567]);
        $this->user->criarPermissoesPadrao();
    }

    private function salvar(array $secoes, array $outros = [])
    {
        return $this->actingAs($this->user)->put('/configuracoes/paginas-prontas/conteudo', ['secoes' => $secoes] + $outros);
    }

    /** Ordem padrão e todos marcados, menos $ocultas */
    private function tudoMenos(string $tipo, array $ocultas, ?array $ordem = null): array
    {
        $ordem ??= array_keys(PaginasProntas::secoesDe($tipo));

        return ['ordem' => $ordem, 'mostrar' => array_values(array_diff($ordem, $ocultas))];
    }

    public function test_sem_escolha_mostra_tudo(): void
    {
        $this->assertNull($this->site->secoes_prontas);
        $this->get('/fulana/lattes')->assertOk()
            ->assertSeeInOrder(['Artigos', 'Resumo', 'Prêmios e títulos', 'Formação acadêmica', 'Áreas de atuação', 'Pesquisa', 'Projeto secreto', 'Publicações', 'Bancas']);
        $this->get('/fulana/cursos-de-extensao')->assertOk()
            ->assertSeeInOrder(['Ministrando agora', 'Grego para iniciantes', 'Cursos que ministrou', 'Latim instrumental', 'Cursos que concluiu', 'Inglês para pós-graduandos']);
    }

    public function test_esconde_os_projetos_do_lattes(): void
    {
        $this->salvar(['lattes' => $this->tudoMenos('lattes', ['projetos'])], ['aba' => 'automaticas'])->assertRedirect(route('configuracoes').'#aba-automaticas');

        $this->assertSame(['lattes' => ['ocultas' => ['projetos']]], $this->site->fresh()->secoes_prontas);
        $this->get('/fulana/lattes')->assertOk()->assertSee('Poesia')->assertDontSee('Projeto secreto')->assertSee('Resumo');
    }

    public function test_esconder_um_grupo_tira_o_numero_e_o_atalho(): void
    {
        $this->salvar(['lattes' => $this->tudoMenos('lattes', ['bancas'])]);

        $this->get('/fulana/lattes')->assertOk()->assertDontSee('Banca B')->assertDontSee('Participações em bancas')
            ->assertDontSee('#bancas', false)->assertSee('Artigo A');
    }

    public function test_muda_a_ordem(): void
    {
        $this->salvar(['extensao' => $this->tudoMenos('extensao', [], ['concluidos', 'ministrando', 'ministrados'])]);
        $this->get('/fulana/cursos-de-extensao')->assertOk()->assertSeeInOrder(['Cursos que concluiu', 'Ministrando agora', 'Cursos que ministrou']);

        // linhas e projetos separados: cada um com o próprio título; a formação antes do resumo vai para a esquerda
        $ordem = ['linhas', 'publicacoes', 'projetos', 'formacao', 'resumo'];
        $this->salvar(['lattes' => $this->tudoMenos('lattes', [], $ordem)]);
        $this->get('/fulana/lattes')->assertOk()
            ->assertSeeInOrder(['id="pesquisa"', 'Linhas de pesquisa', 'Publicações', 'Projetos', 'Projeto secreto', 'Formação acadêmica', 'col-lg-7', 'Resumo'], false);
    }

    public function test_voltar_ao_padrao_limpa_a_escolha(): void
    {
        $this->salvar(['lattes' => $this->tudoMenos('lattes', ['projetos']), 'extensao' => $this->tudoMenos('extensao', ['concluidos'])]);
        $this->get('/fulana/cursos-de-extensao')->assertSee('Latim instrumental')->assertDontSee('Inglês para pós-graduandos');

        // só mexe na página que veio no formulário
        $this->salvar(['lattes' => $this->tudoMenos('lattes', [])]);
        $this->assertSame(['extensao' => ['ocultas' => ['concluidos']]], $this->site->fresh()->secoes_prontas);
        $this->salvar(['extensao' => $this->tudoMenos('extensao', [])]);
        $this->assertNull($this->site->fresh()->secoes_prontas);
    }

    public function test_tudo_escondido_mostra_a_mensagem_de_vazia(): void
    {
        $this->salvar(['extensao' => ['ordem' => ['ministrando', 'ministrados', 'concluidos'], 'mostrar' => []]]);
        $this->get('/fulana/cursos-de-extensao')->assertOk()->assertSee('Nenhum curso de extensão para mostrar.')->assertDontSee('Latim instrumental');
    }

    public function test_ignora_chaves_e_paginas_que_nao_existem(): void
    {
        $this->salvar([
            'lattes' => ['ordem' => ['inventada', 'projetos'], 'mostrar' => ['inventada']],
            'outra' => ['ordem' => ['x'], 'mostrar' => []],
        ]);

        $lattes = $this->site->fresh()->secoes_prontas['lattes'];
        $this->assertSame('projetos', $lattes['ordem'][0]);
        $this->assertNotContains('inventada', $lattes['ordem']);
        $this->assertArrayNotHasKey('outra', $this->site->fresh()->secoes_prontas);
        $this->assertNotContains('projetos', $this->site->fresh()->secoes('lattes'));
    }

    public function test_engrenagem_e_passo_a_passo_tem_a_opcao(): void
    {
        $this->actingAs($this->user)->get('/configuracoes')->assertOk()
            ->assertSee('data-target="#conteudo-lattes"', false)->assertSee('data-target="#conteudo-extensao"', false)
            ->assertSee('O que a página Lattes mostra')->assertSee('O que a página Cursos de extensão mostra')->assertSee('Projetos')->assertSee('Tudo')
            ->assertSee("$('.lista-secoes').sortable", false);
        $this->get('/configuracoes/passo-a-passo/conteudo')->assertOk()->assertSee('O que cada página automática mostra?')->assertSee('Salvar e continuar');

        $this->salvar(['lattes' => $this->tudoMenos('lattes', ['projetos'])], ['passo' => 'menu'])->assertRedirect(route('assistente', 'menu'));
        $total = count(PaginasProntas::secoesDe('lattes'));
        $this->get('/configuracoes/passo-a-passo/conteudo')->assertSee(($total - 1).' de '.$total.' blocos');
        $this->get('/configuracoes')->assertSee(($total - 1).' de '.$total.' blocos');
    }

    public function test_blocos_fechados_vem_so_com_o_titulo(): void
    {
        $extensao = $this->tudoMenos('extensao', []) + ['estado' => ['ministrando' => 'aberto', 'ministrados' => 'aberto', 'concluidos' => 'fechado']];
        $this->salvar(['extensao' => $extensao]);

        $this->assertSame(['extensao' => ['fechadas' => ['concluidos']]], $this->site->fresh()->secoes_prontas);
        $this->get('/fulana/cursos-de-extensao')->assertOk()
            ->assertSeeInOrder(['<h1>Cursos de extensão</h1>', '<section', 'Ministrando agora', 'Grego para iniciantes',
                '<details class="recolhe" id="concluidos">', 'Cursos que concluiu', '<span class="total">1</span>', 'Inglês para pós-graduandos'], false);
        $this->actingAs($this->user)->get('/configuracoes')->assertSee('Tudo, 1 fechado')
            ->assertSee('id="secao-extensao-concluidos-fechado" name="secoes[extensao][estado][concluidos]" value="fechado" checked', false);
    }

    public function test_lattes_fechado(): void
    {
        $estado = array_fill_keys(array_keys(PaginasProntas::secoesDe('lattes')), 'fechado');
        $this->salvar(['lattes' => $this->tudoMenos('lattes', []) + ['estado' => ['bancas' => 'aberto', 'inventada' => 'fechado'] + $estado]]);

        // números e atalhos não fecham; nos grupos da produção ficam os títulos das listas, todas fechadas
        $fechadas = $this->site->fresh()->secoes_prontas['lattes']['fechadas'];
        $this->assertNotContains('numeros', $fechadas);
        $this->assertNotContains('bancas', $fechadas);
        $this->assertContains('publicacoes', $fechadas);
        $this->get('/fulana/lattes')->assertOk()
            ->assertSee('class="numeros"', false)
            ->assertSeeInOrder(['<details class="recolhe">', 'Resumo', 'Meu resumo'], false)
            ->assertSee('<details class="lista" id="publicacoes-artigos-em-periodicos" >', false)
            ->assertSee('<details class="lista" id="bancas-mestrado"  open >', false)
            ->assertDontSee('<details class="lista"  open >', false); // linhas e projetos fechados

        $this->salvar(['lattes' => $this->tudoMenos('lattes', []) + ['estado' => $estado]]);
        $this->actingAs($this->user)->get('/configuracoes')->assertSee('Tudo fechado');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Aluno;
use App\Models\Endereco;
use App\Models\Lattes;
use App\Models\Site;
use App\Models\User;
use App\Services\ReplicadoAlunos;
use App\Support\Cota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Mockery\MockInterface;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class AlunosTest extends TestCase
{
    use RefreshDatabase;

    private function pos(int $codpes, string $nome, string $nivel = 'ME', string $inicio = '2025-03-01'): array
    {
        return ['codpes' => $codpes, 'nompes' => $nome, 'codema' => strtolower(explode(' ', $nome)[0]).'@gmail.com', 'inicio' => $inicio, 'nivpgm' => $nivel, 'nomare' => 'Letras Clássicas'];
    }

    private function ic(int $codpes, string $nome, string $inicio = '2026-08-01', string $titulo = 'Projeto de IC'): array
    {
        return ['codpes' => $codpes, 'nompes' => $nome, 'titprj' => $titulo, 'inicio' => $inicio,
            'nomcur' => 'Letras', 'nomhab' => 'Bacharelado - Habilitação: Português e Grego', 'perhab' => 'Matutino'];
    }

    /** Simula o replicado devolvendo, a cada alunos:sync, a próxima resposta da lista */
    private function replicado(array ...$respostas): void
    {
        $this->mock(ReplicadoAlunos::class, function (MockInterface $m) use ($respostas) {
            $m->shouldReceive('pos')->andReturn(...array_column($respostas, 0));
            $m->shouldReceive('ic')->andReturn(...array_column($respostas, 1));
            $m->shouldReceive('emails')->andReturn([1111111 => 'ana@usp.br']);
            $m->shouldReceive('datas')->andReturn([1111111 => ['id' => '4455667788', 'data' => '2026-11-30']]);
        });
    }

    private function usuario(int $codpes, string $nome = 'Fulana'): User
    {
        $user = User::forceCreate(['name' => $nome, 'email' => 'x'.$codpes.'@usp.br', 'password' => 'x', 'codpes' => $codpes]);
        $user->criarPermissoesPadrao();

        return $user;
    }

    private function admin(): User
    {
        config(['senhaunica.admins' => ['9999999']]);
        $admin = $this->usuario(9999999, 'Admin');
        $admin->givePermissionTo(Permission::where('guard_name', User::$hierarquiaNs)->where('name', 'admin')->first());

        return $admin;
    }

    public function test_sync_copia_pos_e_ic_e_pos_vence(): void
    {
        $this->replicado([
            [$this->pos(1111111, 'Ana Souza', 'DO'), $this->pos(2222222, 'Bruno Lima')],
            [$this->ic(3333333, 'Carla Dias', '2026-08-01', 'Segundo'), $this->ic(3333333, 'Carla Dias', '2025-08-01', 'Primeiro'), $this->ic(1111111, 'Ana Souza')],
        ]);
        $this->artisan('alunos:sync')->assertSuccessful();

        $ana = Aluno::where('codpes', 1111111)->sole();
        $this->assertSame([Aluno::POS, 'DO', 'Letras Clássicas', 'ana@usp.br', '2025-03-01'], [$ana->categoria, $ana->nivel, $ana->programa, $ana->email, $ana->inicio_vinculo->toDateString()]);
        $this->assertSame('Doutorado · Letras Clássicas', $ana->vinculo());
        $this->assertSame(['4455667788', '2026-11-30'], [$ana->id_lattes, $ana->lattes_atualizado_em->toDateString()]);
        $this->assertNull(Aluno::where('codpes', 2222222)->sole()->id_lattes);
        $this->assertSame('bruno@gmail.com', Aluno::where('codpes', 2222222)->sole()->email); // sem e-mail na EMAILPESSOA: o da LOCALIZAPESSOA

        // dois projetos de IC: o início do mais antigo, o título do mais recente
        $carla = Aluno::where('codpes', 3333333)->sole();
        $this->assertSame([Aluno::IC, '2025-08-01', 'Segundo'], [$carla->categoria, $carla->inicio_vinculo->toDateString(), $carla->programa]);
        $this->assertSame(['Letras', 'Bacharelado - Habilitação: Português e Grego (matutino)'], [$carla->curso, $carla->habilitacao]);
        $this->assertNull($ana->curso); // pós: sem curso de graduação
    }

    public function test_sync_nao_altera_nada_se_um_grupo_vier_vazio(): void
    {
        Aluno::create(['codpes' => 1111111, 'nome' => 'Ana', 'categoria' => Aluno::POS]);
        $this->replicado([[$this->pos(2222222, 'Bruno Lima')], []]);

        $this->artisan('alunos:sync')->assertFailed();
        $this->assertNull(Aluno::sole()->vinculo_perdido_em);
    }

    public function test_quem_perde_o_vinculo_nao_entra_mas_o_site_continua_e_volta_com_vinculo_novo(): void
    {
        $this->replicado(
            [[$this->pos(1111111, 'Ana Souza', 'ME', '2023-03-01')], [$this->ic(3333333, 'Carla')]],
            [[$this->pos(2222222, 'Bruno')], [$this->ic(3333333, 'Carla')]],            // Ana defendeu o mestrado
            [[$this->pos(1111111, 'Ana Souza', 'DO', '2026-03-01')], [$this->ic(3333333, 'Carla')]], // e entrou no doutorado
        );
        $this->artisan('alunos:sync')->assertSuccessful();
        $user = $this->usuario(1111111, 'Ana Souza');
        $this->assertTrue(User::autorizado(1111111));

        // entra, o site é criado com o e-mail @usp.br e ela cria uma página
        $this->actingAs($user)->get('/configuracoes')->assertOk()->assertSee('Seu vínculo')->assertSee('Mestrado · Letras Clássicas');
        $site = Site::where('codpes', 1111111)->sole();
        $this->assertSame('ana', $site->endereco->slug);
        $site->paginas()->create(['titulo' => 'Minha pesquisa', 'slug' => 'pesquisa', 'conteudo' => '<p>Tese</p>']);

        $this->artisan('alunos:sync')->assertSuccessful();
        $ana = Aluno::where('codpes', 1111111)->sole();
        $this->assertNotNull($ana->vinculo_perdido_em);
        $this->assertFalse(User::autorizado(1111111));
        $this->assertFalse(User::verificaUsuarioLocal(1111111)); // o login da senha única recusa

        // com a sessão aberta: não configura mais nada; o site continua no ar, mas sai da home e vai para a lista de ex-discentes
        $this->get('/configuracoes')->assertForbidden();
        $this->get('/')->assertOk()->assertSee('Seu vínculo de pós-graduação ou de iniciação científica')
            ->assertDontSee('<span class="nome">Ana Souza', false)->assertSee('Páginas de ex-discentes');
        $this->get('/ex-discentes')->assertOk()->assertSee('Ana Souza');
        $this->get('/ana/pesquisa')->assertOk()->assertSee('Tese')->assertDontSee('Editar esta página');
        $this->get('/ana')->assertOk()->assertSee('Vínculo encerrado em');

        // voltou como doutoranda: mesma pessoa (número USP), mesmo site
        $this->artisan('alunos:sync')->assertSuccessful();
        $this->assertTrue(User::autorizado(1111111));
        $this->get('/configuracoes')->assertOk()->assertSee('Doutorado · Letras Clássicas')->assertSee('desde 01/03/2026');
        $this->get('/')->assertSee('Ana Souza')->assertDontSee('Páginas de ex-discentes');
        $this->get('/ex-discentes')->assertNotFound();
        $this->assertSame(1, Site::count());
        $this->assertSame(1, Aluno::where('codpes', 1111111)->count());
    }

    public function test_quem_nao_e_aluno_de_pos_nem_de_ic_ve_a_mensagem(): void
    {
        $this->assertFalse(User::verificaUsuarioLocal(5555555));
        $this->get('/login?msg=noLocalUser')->assertOk()
            ->assertSee('Você não pode entrar neste portal')
            ->assertSee('alunos de pós-graduação')->assertSee('alunos de iniciação científica')->assertSee('FFLCH');

        $outro = $this->usuario(5555555);
        $this->actingAs($outro)->get('/configuracoes')->assertForbidden();
    }

    public function test_home_explica_o_portal_e_lista_so_quem_criou_site(): void
    {
        $ana = Aluno::create(['codpes' => 1111111, 'nome' => 'Ana Souza', 'categoria' => Aluno::POS]);
        Aluno::create(['codpes' => 2222222, 'nome' => 'Bruno Lima', 'categoria' => Aluno::IC]); // nunca entrou
        $carla = Aluno::create(['codpes' => 3333333, 'nome' => 'Carla Dias', 'categoria' => Aluno::IC]);
        $davi = Aluno::create(['codpes' => 4444444, 'nome' => 'Davi Reis', 'categoria' => Aluno::POS]);

        $comPagina = Site::create(['codpes' => 1111111, 'nome' => 'Ana Souza']);
        Endereco::create(['slug' => 'ana', 'site_id' => $comPagina->id, 'padrao' => true]);
        $comPagina->paginas()->create(['titulo' => 'Pesquisa', 'slug' => 'pesquisa']);

        $comLattes = Site::create(['codpes' => 3333333, 'nome' => 'Carla Dias']);
        Endereco::create(['slug' => 'carla', 'site_id' => $comLattes->id, 'padrao' => true]);
        Lattes::create(['aluno_id' => $carla->id, 'formacao' => [], 'estatisticas' => [], 'premios' => []]);

        $vazio = Site::create(['codpes' => 4444444, 'nome' => 'Davi Reis']); // entrou, mas não fez nada
        Endereco::create(['slug' => 'davi', 'site_id' => $vazio->id, 'padrao' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Quem pode criar uma página')->assertSee('pós-graduação')->assertSee('iniciação científica')->assertSee('vitrine')
            ->assertSeeInOrder(['Ana Souza', 'Carla Dias'])
            ->assertDontSee('Bruno Lima')->assertDontSee('Davi Reis')
            ->assertDontSee('Iniciação científica</span>', false) // a lista não diz a categoria
            ->assertDontSee('Páginas de ex-discentes'); // ninguém perdeu o vínculo: sem o link
        $this->get('/ex-discentes')->assertNotFound();
        $this->assertNotNull($ana);
        $this->assertNotNull($davi);
    }

    public function test_home_mostra_os_numeros_so_de_quem_tem_vinculo(): void
    {
        $pagina = function (int $codpes, string $slug) {
            $site = Site::create(['codpes' => $codpes, 'nome' => $slug]);
            Endereco::create(['slug' => $slug, 'site_id' => $site->id, 'padrao' => true]);
            $site->paginas()->create(['titulo' => 'Pesquisa', 'slug' => 'pesquisa']);
        };
        Aluno::create(['codpes' => 1111111, 'nome' => 'Ana', 'categoria' => Aluno::POS]);
        Aluno::create(['codpes' => 2222222, 'nome' => 'Bia', 'categoria' => Aluno::POS]);
        Aluno::create(['codpes' => 3333333, 'nome' => 'Carla', 'categoria' => Aluno::POS]);
        Aluno::create(['codpes' => 4444444, 'nome' => 'Davi', 'categoria' => Aluno::IC]);
        Aluno::create(['codpes' => 5555555, 'nome' => 'Eva', 'categoria' => Aluno::IC]);
        // ex-discentes, com página: não entram em nenhum número da home
        Aluno::create(['codpes' => 6666666, 'nome' => 'Fábio', 'categoria' => Aluno::POS, 'vinculo_perdido_em' => '2026-06-30 03:00:00']);
        Aluno::create(['codpes' => 7777777, 'nome' => 'Gil', 'categoria' => Aluno::IC, 'vinculo_perdido_em' => '2026-06-30 03:00:00']);
        $pagina(1111111, 'ana');
        $pagina(2222222, 'bia');
        $pagina(4444444, 'davi');
        $pagina(6666666, 'fabio');
        $pagina(7777777, 'gil');

        $this->get('/')->assertOk()->assertSeeInOrder([
            'discentes de pós-graduação', '3', '2 com página',
            'discentes de iniciação científica', '2', '1 com página',
            'páginas publicadas', '3', '2 de pós · 1 de IC',
        ]);
        $this->get('/ex-discentes')->assertOk()->assertDontSee('páginas publicadas');
    }

    public function test_telas_do_admin(): void
    {
        Storage::fake();
        $ana = Aluno::create(['codpes' => 1111111, 'nome' => 'Ana Souza', 'email' => 'ana@usp.br', 'categoria' => Aluno::POS, 'nivel' => 'DO', 'inicio_vinculo' => '2024-03-01',
            'id_lattes' => '4455667788', 'lattes_atualizado_em' => '2026-11-30']);
        Aluno::create(['codpes' => 3333333, 'nome' => 'Carla Dias', 'email' => 'carla@usp.br', 'categoria' => Aluno::IC, 'inicio_vinculo' => '2026-08-01',
            'programa' => 'Tragédia grega', 'curso' => 'Letras', 'habilitacao' => 'Bacharelado - Habilitação: Português e Grego (matutino)']);
        Aluno::create(['codpes' => 2222222, 'nome' => 'Bruno Ex', 'categoria' => Aluno::POS, 'vinculo_perdido_em' => '2026-06-30 03:00:00']);
        $site = Site::create(['codpes' => 2222222, 'nome' => 'Bruno Ex']);
        Endereco::create(['slug' => 'bruno', 'site_id' => $site->id, 'padrao' => true]);
        $site->arquivos()->create(['caminho' => 'a', 'nome' => 'tese.pdf', 'tamanho' => 3 * 1024 * 1024]);
        Site::create(['codpes' => 1111111, 'nome' => 'Ana Souza'])->imagens()->create(['caminho' => 'b', 'tamanho' => 1024 * 1024]);

        $this->actingAs($this->usuario(1111111, 'Ana Souza'))->get('/admin/alunos')->assertForbidden();

        $this->actingAs($this->admin());
        $this->get('/admin/alunos')->assertOk()
            ->assertSeeInOrder(['1111111', 'Ana Souza', 'ana@usp.br', 'Pós-graduação', 'Doutorado', '01/03/2024'])
            ->assertSee('3333333')->assertSee('Iniciação científica')->assertSee('01/08/2026')
            ->assertDontSee('Bruno Ex');
        $this->get('/admin/alunos')->assertSee('action="'.route('SenhaunicaLoginAs').'"', false)
            ->assertSee('name="codpes" value="1111111" aria-label="Logar como Ana Souza"', false);
        $this->get('/admin/alunos?categoria=ic')->assertOk()->assertSee('Carla Dias')->assertDontSee('ana@usp.br')
            ->assertSeeInOrder(['Letras', 'Bacharelado - Habilitação: Português e Grego (matutino)', 'Projeto: Tragédia grega']);
        $this->get('/admin/alunos')->assertSee('http://lattes.cnpq.br/4455667788')->assertSee('atualizado em 30/11/2026')
            ->assertSee('1 de 2 (50%)')->assertSee('pós-graduação 100%')->assertSee('iniciação científica 0%');
        $this->get('/admin/alunos?lattes=1')->assertOk()->assertSee('Ana Souza')->assertDontSee('Carla Dias');
        $csv = $this->get('/admin/alunos?csv=1')->assertOk()->streamedContent();
        $this->assertStringContainsString('1111111;"Ana Souza";ana@usp.br;Pós-graduação;Doutorado', $csv);
        $this->assertStringContainsString('http://lattes.cnpq.br/4455667788;30/11/2026', $csv);
        $this->assertStringContainsString('"Tragédia grega";Letras;"Bacharelado - Habilitação: Português e Grego (matutino)";01/08/2026', $csv);

        $this->get('/admin/sem-vinculo')->assertRedirect('/admin/sites?vinculo=sem');
        $this->get('/admin/sites?vinculo=sem')->assertOk()->assertSeeInOrder(['Bruno Ex', '2222222', 'Perdeu o vínculo em 30/06/2026'])->assertDontSee('ana@usp.br')
            ->assertDontSee('<strong>Ana Souza</strong>', false);
        $this->get('/admin/sites?vinculo=com')->assertOk()->assertSee('Ana Souza')->assertDontSee('<strong>Bruno Ex</strong>', false);
        $this->get('/admin/sites')->assertOk()->assertSee('Bruno Ex')->assertSee('Ana Souza')->assertSee('Perdeu o vínculo em 30/06/2026');
        $this->get('/admin/disco')->assertOk()->assertSee('4,0 MB')->assertSeeInOrder(['Bruno Ex', '3,0 MB', 'Ana Souza', '1,0 MB']);
        $this->assertSame(4 * 1024 * 1024, Cota::total());
        $this->assertNotNull($ana);
    }

    public function test_admin_ve_quem_criou_a_pagina(): void
    {
        $aluno = fn ($codpes, $nome) => Aluno::create(['codpes' => $codpes, 'nome' => $nome, 'categoria' => Aluno::POS, 'nivel' => 'ME']);
        $site = function ($codpes, $nome, $slug, array $dados = []) {
            $site = Site::create(['codpes' => $codpes, 'nome' => $nome] + $dados);
            Endereco::create(['slug' => $slug, 'site_id' => $site->id, 'padrao' => true]);

            return $site;
        };
        $aluno(1111111, 'Ana Publicada');
        $site(1111111, 'Ana Publicada', 'ana')->paginas()->create(['titulo' => 'Sobre', 'slug' => 'sobre', 'conteudo' => '<p>Oi</p>']);
        $aluno(2222222, 'Bia Vazia');
        $site(2222222, 'Bia Vazia', 'bia'); // entrou, mas ainda não tem página nem Lattes
        $aluno(3333333, 'Caio Desligou');
        $site(3333333, 'Caio Desligou', 'caio', ['sem_pagina' => true])->paginas()->create(['titulo' => 'Sobre', 'slug' => 'sobre', 'conteudo' => '<p>Oi</p>']);
        $aluno(4444444, 'Duda Nunca');

        $this->actingAs($this->admin());
        $this->get('/admin/alunos')->assertOk()
            ->assertSeeInOrder(['1', 'com página publicada'])
            ->assertSeeInOrder(['Ana Publicada', 'Publicada', 'href="'.route('site', 'ana').'"', 'Ver página',
                'Bia Vazia', 'Ainda sem conteúdo', 'Caio Desligou', 'Desativada pelo aluno', 'Duda Nunca'], false);

        $csv = $this->get('/admin/alunos?csv=1')->assertOk()->streamedContent();
        $this->assertStringContainsString('"Página publicada";"Endereço da página"', $csv);
        $this->assertStringContainsString(';sim;sim;'.route('site', 'ana').';', $csv);
        $this->assertStringContainsString(';sim;"não (desativada pelo aluno)";;', $csv);
        $this->assertMatchesRegularExpression('/4444444;"Duda Nunca".*;não;não;;/', $csv);

        // filtro: com ou sem página publicada, junto com os outros e na planilha
        $this->get('/admin/alunos?pagina=com')->assertOk()->assertSee('Ana Publicada')
            ->assertDontSee('Bia Vazia')->assertDontSee('Caio Desligou')->assertDontSee('Duda Nunca')
            ->assertSee('href="'.e(route('admin.alunos', ['categoria' => 'pos', 'pagina' => 'com'])).'"', false);
        $this->get('/admin/alunos?pagina=sem')->assertOk()->assertDontSee('Ana Publicada')
            ->assertSee('Bia Vazia')->assertSee('Caio Desligou')->assertSee('Duda Nunca');
        $this->get('/admin/alunos?pagina=inventado')->assertOk()->assertSee('Ana Publicada')->assertSee('Duda Nunca');
        $this->get('/admin/alunos?pagina=sem&categoria=ic')->assertOk()->assertDontSee('Bia Vazia');
        $csv = $this->get('/admin/alunos?csv=1&pagina=com')->assertOk()->streamedContent();
        $this->assertStringContainsString('Ana Publicada', $csv);
        $this->assertStringNotContainsString('Duda Nunca', $csv);
    }

    public function test_cota_de_disco(): void
    {
        Storage::fake();
        config(['discentes.cota_mb' => 1]);
        Aluno::create(['codpes' => 1111111, 'nome' => 'Ana Souza', 'categoria' => Aluno::POS]);
        $user = $this->usuario(1111111, 'Ana Souza');
        $this->actingAs($user);

        $this->post('/configuracoes/arquivos', ['aba' => 'arquivos', 'arquivo' => UploadedFile::fake()->create('a.pdf', 600)])->assertSessionHas('alert-success');
        $site = Site::sole();
        $this->assertSame(600 * 1024, $site->arquivos()->sole()->tamanho);

        // não cabe: pelo formulário volta com aviso; pelo editor, JSON com a mensagem
        $this->post('/configuracoes/arquivos', ['aba' => 'arquivos', 'arquivo' => UploadedFile::fake()->create('b.pdf', 600)])->assertSessionHas('alert-warning');
        $this->postJson('/configuracoes/imagens', ['imagem' => UploadedFile::fake()->create('c.jpg', 600, 'image/jpeg')])
            ->assertStatus(422)->assertJsonFragment(['message' => Cota::mensagemCheia($site)]);
        $this->assertSame(1, $site->arquivos()->count() + $site->imagens()->count());

        // a aba mostra o tamanho de cada um, a soma e quanto falta
        $this->get('/configuracoes')->assertOk()->assertSee('600 KB')->assertSee('usados de 1,0 MB')->assertSee('Total: 1 item');
        $this->getJson('/configuracoes/arquivos')->assertOk()->assertJsonFragment(['tamanho' => '600 KB']);

        // cabe uma imagem pequena
        $this->postJson('/configuracoes/imagens', ['imagem' => UploadedFile::fake()->image('d.jpg', 10, 10)])->assertOk();
    }

    public function test_cota_padrao_e_200_mb(): void
    {
        $this->assertSame(200 * 1024 * 1024, Cota::limite());
        $this->assertSame('1,5 KB', Cota::formatar(1536));
        $this->assertSame('200 MB', Cota::formatar(200 * 1024 * 1024));
    }
}

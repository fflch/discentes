<?php

namespace Tests\Feature;

use App\Mail\AvisoModeracao;
use App\Models\Aluno;
use App\Models\Endereco;
use App\Models\Site;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ModeracaoTest extends TestCase
{
    use RefreshDatabase;

    private Aluno $aluno;

    private Site $site;

    private User $user;

    private User $admin;

    private string $arquivo;

    private string $imagem;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        Mail::fake();
        Storage::put('arquivos/1/tese.pdf', 'pdf');
        Storage::put('imagens/1/foto.jpg', 'jpg');

        $this->aluno = Aluno::create(['codpes' => 1111111, 'nome' => 'Ana Souza', 'email' => 'ana@usp.br', 'categoria' => Aluno::POS]);
        $this->site = Site::create(['codpes' => 1111111, 'nome' => 'Ana Souza']);
        Endereco::create(['slug' => 'ana', 'site_id' => $this->site->id, 'padrao' => true]);
        $this->site->paginas()->create(['titulo' => 'Pesquisa', 'slug' => 'pesquisa', 'conteudo' => '<p>Minha tese</p>']);
        $this->arquivo = route('arquivos.show', $this->site->arquivos()->create(['caminho' => 'arquivos/1/tese.pdf', 'nome' => 'tese.pdf', 'tamanho' => 3]), false);
        $this->imagem = route('imagens.show', $this->site->imagens()->create(['caminho' => 'imagens/1/foto.jpg', 'tamanho' => 3]), false);

        $this->user = User::forceCreate(['name' => 'Ana Souza', 'email' => 'ana@usp.br', 'password' => 'x', 'codpes' => 1111111]);
        $this->user->criarPermissoesPadrao();
        config(['senhaunica.admins' => ['9999999']]);
        $this->admin = User::forceCreate(['name' => 'Admin', 'email' => 'admin@usp.br', 'password' => 'x', 'codpes' => 9999999]);
        $this->admin->givePermissionTo(Permission::where('guard_name', User::$hierarquiaNs)->where('name', 'admin')->first());
    }

    private function noAr(bool $esperado): void
    {
        auth()->logout();
        foreach (['/ana', '/ana/pesquisa', $this->arquivo, $this->imagem] as $url) {
            $this->get($url)->assertStatus($esperado ? 200 : 404);
        }
        $esperado ? $this->get('/')->assertSee('Ana Souza') : $this->get('/')->assertDontSee('Ana Souza');
    }

    public function test_admin_desativa_e_reativa_o_site_sem_apagar_nada(): void
    {
        $this->noAr(true);

        $this->actingAs($this->admin)->get('/admin/sites/'.$this->site->id.'/desativar')->assertOk()->assertSee('ana@usp.br');
        $this->post('/admin/sites/'.$this->site->id.'/desativar', ['motivo' => 'curto'])->assertSessionHasErrors('motivo');
        $this->post('/admin/sites/'.$this->site->id.'/desativar', ['motivo' => 'Conteúdo sem relação com a pesquisa acadêmica.'])
            ->assertRedirect(route('admin.moderacao'))->assertSessionHas('alert-success');
        Mail::assertSent(AvisoModeracao::class, fn ($m) => $m->hasTo('ana@usp.br') && $m->tipo === 'desativacao' && str_contains($m->motivo, 'sem relação'));

        $this->noAr(false);
        $this->assertSame(1, $this->site->paginas()->count()); // nada foi apagado
        $this->actingAs($this->admin)->get('/admin/moderacao')->assertOk()->assertSee('Conteúdo sem relação com a pesquisa acadêmica.');
        $this->get($this->arquivo)->assertOk(); // o admin ainda vê os arquivos

        // a aluna ainda entra, vê o motivo e os próprios arquivos, mas não consegue reativar
        $this->actingAs($this->user)->get('/configuracoes')->assertOk()->assertSee('Seu site foi desativado pela administração')->assertSee('sem relação');
        $this->get($this->imagem)->assertOk();
        $this->put('/configuracoes/ter-pagina', ['ter_pagina' => 1]);
        $this->get('/ana')->assertNotFound();
        $this->post('/admin/sites/'.$this->site->id.'/reativar')->assertForbidden();

        $this->actingAs($this->admin)->post('/admin/sites/'.$this->site->id.'/reativar')->assertSessionHas('alert-success');
        Mail::assertSent(AvisoModeracao::class, fn ($m) => $m->tipo === 'reativacao');
        $this->noAr(true);
    }

    public function test_admin_bloqueia_o_aluno_e_ele_recebe_email(): void
    {
        $this->actingAs($this->admin)->get('/admin/alunos')->assertOk()->assertSee(route('admin.alunos.bloquear', $this->aluno));
        $this->post('/admin/alunos/'.$this->aluno->id.'/bloquear', ['motivo' => 'Publicação de propaganda comercial.'])->assertSessionHas('alert-success');

        Mail::assertSent(AvisoModeracao::class, function ($m) {
            $html = $m->render();

            return $m->hasTo('ana@usp.br') && $m->tipo === 'bloqueio'
                && str_contains($html, 'bloqueado') && str_contains($html, 'Publicação de propaganda comercial.');
        });
        $this->assertFalse(User::autorizado(1111111));
        $this->assertFalse(User::verificaUsuarioLocal(1111111));
        $this->noAr(false);

        // com a sessão aberta
        $this->actingAs($this->user)->get('/configuracoes')->assertForbidden();
        $this->get('/')->assertSee('Seu acesso ao portal foi bloqueado');

        // o vínculo continua, mas o bloqueio também; a sincronização não desfaz o bloqueio
        $this->actingAs($this->admin)->get('/admin/moderacao')->assertOk()->assertSee('Publicação de propaganda comercial.');
        $this->post('/admin/alunos/'.$this->aluno->id.'/desbloquear')->assertSessionHas('alert-success');
        Mail::assertSent(AvisoModeracao::class, fn ($m) => $m->tipo === 'desbloqueio');
        $this->assertTrue(User::autorizado(1111111));
        $this->noAr(true);
    }

    public function test_aluno_sem_email_e_bloqueado_mesmo_assim(): void
    {
        $this->aluno->update(['email' => null]);
        $this->actingAs($this->admin)->post('/admin/alunos/'.$this->aluno->id.'/bloquear', ['motivo' => 'Conteúdo fora das regras do portal.'])
            ->assertSessionHas('alert-success', fn ($m) => str_contains($m, 'não foi possível enviar o e-mail'));
        Mail::assertNothingSent();
        $this->assertNotNull($this->aluno->fresh()->bloqueado_em);
    }

    public function test_admin_apaga_o_site_com_paginas_e_arquivos_e_ve_o_vinculo_do_dono(): void
    {
        $this->site->update(['foto_id' => $this->site->imagens()->value('id')]);
        $this->actingAs($this->admin);
        $this->get('/admin/sites')->assertSee('Com vínculo: Pós-graduação')->assertSee(route('admin.sites.apagar', $this->site));
        $this->get(route('admin.sites.apagar', $this->site))->assertOk()
            ->assertSee('Ainda tem vínculo')->assertSee('1 página')->assertSee('Pesquisa')->assertSee('1 imagem')->assertSee('1 arquivo')->assertSee('/ana');

        // sem digitar o número USP, nada acontece
        $this->delete(route('admin.sites.destroy', $this->site), ['confirmacao' => '123'])->assertSessionHasErrors('confirmacao');
        $this->assertModelExists($this->site);

        $this->delete(route('admin.sites.destroy', $this->site), ['confirmacao' => '1111111'])->assertRedirect(route('admin.sites'));
        $this->assertModelMissing($this->site);
        $this->assertDatabaseCount('paginas', 0);
        $this->assertDatabaseCount('arquivos', 0);
        $this->assertDatabaseCount('imagens', 0);
        $this->assertDatabaseCount('enderecos', 0);
        Storage::assertMissing('arquivos/1/tese.pdf');
        Storage::assertMissing('imagens/1/foto.jpg');
        $this->assertModelExists($this->aluno); // o cadastro fica
        $this->noAr(false);
    }

    public function test_apagar_mostra_quem_perdeu_o_vinculo(): void
    {
        $this->aluno->update(['vinculo_perdido_em' => '2026-06-30 03:00:00']);
        $this->actingAs($this->admin)->get(route('admin.sites.apagar', $this->site))->assertSee('Perdeu o vínculo')->assertSee('30/06/2026');
        $this->get('/admin/sites')->assertSee('Perdeu o vínculo em 30/06/2026');
        $this->actingAs($this->user)->get(route('admin.sites.apagar', $this->site))->assertForbidden();
        $this->delete(route('admin.sites.destroy', $this->site), ['confirmacao' => '1111111'])->assertForbidden();
    }

    public function test_so_o_admin_modera(): void
    {
        $this->actingAs($this->user)->post('/admin/alunos/'.$this->aluno->id.'/bloquear', ['motivo' => 'Tentando me bloquear sozinha.'])->assertForbidden();
        $this->get('/admin/moderacao')->assertForbidden();
        $this->assertNull($this->aluno->fresh()->bloqueado_em);
    }
}

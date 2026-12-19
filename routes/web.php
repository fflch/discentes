<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ArquivoController;
use App\Http\Controllers\AssistenteController;
use App\Http\Controllers\ConfiguracaoController;
use App\Http\Controllers\ExtensaoController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\IdiomasController;
use App\Http\Controllers\ImagemController;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\PaginaController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\VersaoController;
use App\Support\Idiomas;
use Illuminate\Support\Facades\Route;

Route::get('/', [IndexController::class, 'index'])->name('home');
Route::get('/ex-discentes', [IndexController::class, 'exDiscentes'])->name('ex-discentes');
Route::get('/cursos-de-extensao', [ExtensaoController::class, 'index'])->name('extensao');
Route::get('/imagens/{imagem}', [ImagemController::class, 'show'])->name('imagens.show');
Route::get('/arquivos/{arquivo}', [ArquivoController::class, 'show'])->name('arquivos.show');

Route::middleware(['auth', 'can:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/alunos', [AdminController::class, 'alunos'])->name('alunos');
    Route::get('/sites', [AdminController::class, 'sites'])->name('sites');
    Route::get('/paginas/idiomas', [AdminController::class, 'idiomas'])->name('idiomas');
    Route::redirect('/sem-vinculo', '/admin/sites?vinculo=sem'); // antiga tela, hoje um filtro de "Sites criados"
    Route::get('/disco', [AdminController::class, 'disco'])->name('disco');
    // moderação: desativar sites e bloquear alunos, sempre com motivo e aviso por e-mail
    Route::get('/moderacao', [AdminController::class, 'moderacao'])->name('moderacao');
    Route::get('/sites/{site}/desativar', [AdminController::class, 'desativarForm'])->name('sites.desativar');
    Route::post('/sites/{site}/desativar', [AdminController::class, 'desativar']);
    Route::post('/sites/{site}/reativar', [AdminController::class, 'reativar'])->name('sites.reativar');
    // apagar de vez: páginas, versões, menu, endereços, imagens e arquivos (o cadastro do aluno e o Lattes ficam)
    Route::get('/sites/{site}/apagar', [AdminController::class, 'apagarForm'])->name('sites.apagar');
    Route::delete('/sites/{site}', [AdminController::class, 'apagar'])->name('sites.destroy');
    Route::get('/alunos/{aluno}/bloquear', [AdminController::class, 'bloquearForm'])->name('alunos.bloquear');
    Route::post('/alunos/{aluno}/bloquear', [AdminController::class, 'bloquear']);
    Route::post('/alunos/{aluno}/desbloquear', [AdminController::class, 'desbloquear'])->name('alunos.desbloquear');
});

// Cada pessoa (aluno de pós ou de IC com vínculo, ou admin) configura só o próprio site
Route::middleware(['auth', 'can:configurar-site'])->prefix('configuracoes')->group(function () {
    Route::get('/', [ConfiguracaoController::class, 'index'])->name('configuracoes');
    Route::get('/passo-a-passo/{passo?}', [AssistenteController::class, 'show'])->name('assistente');
    Route::put('/ter-pagina', [ConfiguracaoController::class, 'terPagina'])->name('configuracoes.ter-pagina');
    Route::put('/paginas-prontas', [AssistenteController::class, 'prontas'])->name('configuracoes.prontas');
    Route::put('/paginas-prontas/conteudo', [ConfiguracaoController::class, 'secoes'])->name('configuracoes.secoes');
    Route::put('/endereco', [ConfiguracaoController::class, 'endereco'])->name('configuracoes.endereco');
    Route::put('/cores', [ConfiguracaoController::class, 'cores'])->name('configuracoes.cores');
    Route::get('/idiomas', [IdiomasController::class, 'index'])->name('configuracoes.idiomas');
    // um idioma por vez: ligar já abre o passo a passo dele; desligar tira a versão do ar, sem apagar as páginas
    Route::post('/idiomas/{idioma}/ativar', [IdiomasController::class, 'ativar'])->whereIn('idioma', array_keys(Idiomas::TODOS))->name('idiomas.ativar');
    Route::post('/idiomas/{idioma}/desativar', [IdiomasController::class, 'desativar'])->whereIn('idioma', array_keys(Idiomas::TODOS))->name('idiomas.desativar');
    Route::get('/idiomas/{idioma}/{passo?}', [IdiomasController::class, 'show'])->whereIn('idioma', array_keys(Idiomas::TODOS))->name('idiomas.assistente');
    Route::put('/foto', [FotoController::class, 'update'])->name('configuracoes.foto');
    Route::delete('/foto', [FotoController::class, 'destroy']);
    Route::put('/menu', [ConfiguracaoController::class, 'menu'])->name('configuracoes.menu');
    Route::get('/arquivos', [ArquivoController::class, 'index'])->name('arquivos.index');
    Route::post('/arquivos', [ArquivoController::class, 'store'])->name('arquivos.store');
    Route::post('/imagens', [ImagemController::class, 'store'])->name('imagens.store');
    Route::delete('/imagens/{imagem}', [ImagemController::class, 'destroy'])->name('imagens.destroy');
    Route::delete('/arquivos/{arquivo}', [ArquivoController::class, 'destroy'])->name('arquivos.destroy');
    Route::put('/paginas/{pagina}/conteudo', [PaginaController::class, 'updateConteudo'])->name('paginas.conteudo');
    Route::get('/paginas/{pagina}/versoes', [VersaoController::class, 'index'])->name('versoes.index');
    Route::get('/paginas/{pagina}/versoes/{versao}', [VersaoController::class, 'show'])->name('versoes.show');
    Route::post('/paginas/{pagina}/versoes/{versao}/reverter', [VersaoController::class, 'reverter'])->name('versoes.reverter');
    Route::resource('paginas', PaginaController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
});

// Sites dos alunos. fallback() deixa esta rota por último: as rotas do sistema sempre vencem.
// /fulano/en e /fulano/en/pagina: a versão do site em outro idioma (só os códigos de Idiomas::TODOS)
Route::get('/{slug}/{idioma}/{pagina?}', [SiteController::class, 'idioma'])->whereIn('idioma', array_keys(Idiomas::TODOS))->name('site.idioma');
Route::get('/{slug}/{pagina?}', [SiteController::class, 'show'])->name('site')->fallback();

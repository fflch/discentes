@extends('layout')

@section('title', 'Configurar meu site')

@php
  $enderecoSite = $site->endereco ? route('site', $site->endereco->slug) : null;
  $prontasTodas = App\Support\PaginasProntas::TODAS;
  // cada aba guarda o que é dela; a página desativada só tem a aba geral (o resto volta como estava ao ativar)
  $abas = $site->sem_pagina
      ? ['geral' => 'Geral']
      : ['geral' => 'Geral', 'paginas' => 'Minhas páginas', 'arquivos' => 'Arquivos', 'automaticas' => 'Páginas automáticas', 'menu' => 'Menu', 'blocos' => 'Blocos laterais'];
@endphp

@section('content')
<style>
  .abas-config { flex-wrap: nowrap; overflow-x: auto; overflow-y: hidden; margin-bottom: 1.5rem; scrollbar-width: thin; }
  .abas-config .nav-link { white-space: nowrap; color: var(--fflch-muted, #5f6368); }
  .abas-config .nav-link.active { color: var(--fflch-blue); font-weight: 600; }
  .config .tab-pane > .card:last-child { margin-bottom: 0; }
  .endereco-copiavel { display: inline-flex; align-items: center; gap: .25rem; max-width: 100%; min-width: 0; }
  .endereco-copiavel a { overflow-wrap: anywhere; }
  .endereco-copiavel button { flex: 0 0 auto; padding: .1rem .35rem; border: 0; background: none; color: var(--fflch-muted, #5f6368); }
  .endereco-copiavel button:hover, .endereco-copiavel button:focus { color: var(--fflch-blue); }
  .ajuda-aba { display: flex; gap: .75rem; padding: .85rem 1rem; margin-bottom: 1.25rem; border-radius: .6rem; background: var(--fflch-blue-50, #eef2fa); border-left: 4px solid var(--fflch-blue); }
  .ajuda-aba > i { color: var(--fflch-blue); margin-top: .2rem; }
  .ajuda-aba ul { padding-left: 1.1rem; font-size: .92rem; color: var(--fflch-ink, #24272b); }
  .ajuda-aba li + li { margin-top: .2rem; }
  .lugares .badge { font-weight: 500; font-size: .8rem; margin: 0 .2rem .2rem 0; }
  .badge-lugar { background: var(--fflch-blue-50, #eef2fa); color: var(--fflch-blue); border: 1px solid var(--fflch-line, #e4e2dd); }
  .tabela-config td, .tabela-config th { vertical-align: middle; }
  @media (max-width: 767px) {
    .tabela-config thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    .tabela-config, .tabela-config tbody, .tabela-config tr, .tabela-config td { display: block; }
    .tabela-config tr { border: 1px solid #dee2e6; border-radius: .5rem; padding: .5rem .75rem; margin-bottom: .75rem; }
    .tabela-config td { border: 0; padding: .25rem 0; text-align: left !important; }
    .tabela-config td[data-rotulo]::before { content: attr(data-rotulo) ": "; color: var(--fflch-muted, #5f6368); font-size: .85rem; }
  }
</style>

<div class="config">
  <div class="d-flex flex-wrap align-items-baseline justify-content-between mb-2" style="gap: .5rem">
    <h1 class="h3 mb-0">Configurar meu site</h1>
    @if ($enderecoSite && ! $site->sem_pagina)
      <a href="{{ $enderecoSite }}" target="_blank" rel="noopener">Ver meu site <i class="fas fa-external-link-alt"></i></a>
    @endif
  </div>

  <ul class="nav nav-tabs abas-config" role="tablist">
    @foreach ($abas as $chave => $nome)
      <li class="nav-item">
        {{-- "aba-" na frente: o tema já usa id="menu" na barra do topo --}}
        <a class="nav-link @if ($loop->first) active @endif" id="aba-{{ $chave }}-link" data-toggle="tab" href="#aba-{{ $chave }}" role="tab"
          aria-controls="aba-{{ $chave }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $nome }}</a>
      </li>
    @endforeach
  </ul>

  <div class="tab-content">
    <div class="tab-pane fade show active" id="aba-geral" role="tabpanel" aria-labelledby="aba-geral-link">
      @include('configuracoes.ajuda', ['texto' => 'Escolhas que valem para o site inteiro.', 'dicas' => array_filter([
          $enderecoSite ? 'Seu site fica em <strong>'.e(preg_replace('#^https?://#', '', $enderecoSite)).'</strong>. É este endereço que você divulga; o link alternativo, em "Endereços", leva ao mesmo lugar.' : null,
          'Desativar a página não apaga nada: suas páginas, arquivos e escolhas voltam como estavam quando você ativar de novo.',
          'As mudanças valem assim que você clica em salvar, em cada quadro. Use "Ver meu site", no alto, para conferir.',
          'Prefere ir por partes? O <a href="'.route('assistente').'">passo a passo</a> faz uma pergunta por tela.',
      ])])
      <div class="card mb-4">
        <h2 class="card-header h5 mb-0">Ter uma página</h2>
        <div class="card-body">@include('configuracoes.ter-pagina')</div>
      </div>
      @include('configuracoes.foto')
      @unless ($site->sem_pagina)
        @if ($paginas->isNotEmpty() || $prontas)
          <div class="card mb-4">
            <h2 class="card-header h5 mb-0">Página inicial</h2>
            <div class="card-body">
              <p class="text-muted small">Quem digita o endereço do seu site cai nesta página. Sem escolha, ela é o seu Lattes;
                pode ser uma página sua, como uma apresentação da sua pesquisa.</p>
              <form method="post" action="{{ route('configuracoes.menu') }}">
                @csrf @method('put')
                <input type="hidden" name="aba" value="geral">
                @include('configuracoes.pagina-inicial')
                <button class="btn btn-primary">Salvar página inicial</button>
              </form>
            </div>
          </div>
        @endif
        <div class="card mb-4">
          <h2 class="card-header h5 mb-0">Cores</h2>
          <div class="card-body">@include('configuracoes.cores')</div>
        </div>
        <div class="card mb-4">
          <h2 class="card-header h5 mb-0">Endereços</h2>
          <div class="card-body">@include('configuracoes.link')</div>
        </div>
        <div class="card mb-4">
          <h2 class="card-header h5 mb-0">Idiomas</h2>
          <div class="card-body">
            @php $outros = array_map(fn ($c) => App\Support\Idiomas::TODOS[$c]['pt'], array_intersect($site->idiomas ?? [], array_keys(App\Support\Idiomas::TODOS))); @endphp
            <p class="text-muted small">
              @if ($outros)
                Seu site está em {{ Illuminate\Support\Arr::join(['português', ...$outros], ', ', ' e ') }}.
              @else
                Seu site está só em português. Você pode ter a página também em inglês, espanhol, francês, alemão, italiano e outros idiomas.
              @endif
            </p>
            <a class="btn btn-outline-primary" href="{{ route('configuracoes.idiomas') }}"><i class="fas fa-language"></i> Configurar minha página em outros idiomas</a>
          </div>
        </div>
      @endunless
    </div>

    @unless ($site->sem_pagina)
      <div class="tab-pane fade" id="aba-paginas" role="tabpanel" aria-labelledby="aba-paginas-link">@include('configuracoes.aba-paginas')</div>
      <div class="tab-pane fade" id="aba-arquivos" role="tabpanel" aria-labelledby="aba-arquivos-link">@include('configuracoes.aba-arquivos')</div>
      <div class="tab-pane fade" id="aba-automaticas" role="tabpanel" aria-labelledby="aba-automaticas-link">@include('configuracoes.aba-automaticas')</div>
      <div class="tab-pane fade" id="aba-menu" role="tabpanel" aria-labelledby="aba-menu-link">
        @include('configuracoes.ajuda', ['texto' => 'O menu é a barra de links no alto do seu site. Aqui você escolhe o que entra nele, em que ordem e com que nome.', 'dicas' => [
            'Acrescente páginas suas ou automáticas pelos botões do quadro "Acrescentar ao menu". As que já estão no menu aparecem com ✓.',
            'Um <strong>título para agrupar</strong> não leva a página nenhuma: ao clicar nele, abre a lista dos subitens. Bom para juntar, por exemplo, "Pesquisa" com Projeto, Publicações e Apresentações.',
            'Uma página com subitens aparece como a primeira da lista que se abre.',
            'O nome no menu pode ser diferente do título da página: escreva no campo. Em branco, vale o título.',
            '"Tirar do menu" não apaga a página: ela continua no ar pelo endereço.',
            'Nada muda no site até você clicar em <strong>Salvar menu</strong>.',
        ]])
        @if ($paginas->isNotEmpty() || $prontas || $menuItens->isNotEmpty())
          <form method="post" action="{{ route('configuracoes.menu') }}">
            @csrf @method('put')
            <input type="hidden" name="aba" value="menu">
            @include('configuracoes.menu-itens')
            <button class="btn btn-primary">Salvar menu</button>
          </form>
        @else
          <p>Crie uma página na aba "Minhas páginas" para montar o menu.</p>
        @endif
      </div>
      <div class="tab-pane fade" id="aba-blocos" role="tabpanel" aria-labelledby="aba-blocos-link">@include('configuracoes.aba-blocos')</div>
    @endunless
  </div>
</div>
@endsection

@section('javascripts_bottom')
@parent
<script>
  // a aba aberta fica no endereço (#menu): ao salvar, ao recarregar e ao compartilhar o link, volta para ela
  (function () {
    const abrir = () => { const aba = document.querySelector('.abas-config a[href="' + location.hash + '"]'); if (aba) $(aba).tab('show'); };
    abrir();
    window.addEventListener('hashchange', abrir);
    // caminho completo: o tema usa <base>, que levaria um "#menu" sozinho para a raiz do sistema
    $('.abas-config a').on('shown.bs.tab', e => history.replaceState(null, '', location.pathname + location.search + e.target.getAttribute('href')));
  })();

  // botões de copiar endereço
  $(document).on('click', '[data-copiar]', async function () {
    const texto = this.dataset.copiar, icone = $(this).find('i');
    try {
      await navigator.clipboard.writeText(texto);
      icone.attr('class', 'fas fa-check');
      setTimeout(() => icone.attr('class', 'far fa-copy'), 1500);
    } catch {
      prompt('Copie o endereço:', texto); // sem https o navegador não deixa copiar direto
    }
  });
</script>
@endsection

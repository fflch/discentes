@extends('layout')

{{--
  Passo a passo dos outros idiomas (IdiomasController). As telas são sempre em português; o que muda é o idioma das páginas.
  $idioma null = primeiro passo, a escolha dos idiomas. Depois, os passos de cada idioma, um idioma por vez.
--}}
@php
  $nomeIdioma = $idioma ? App\Support\Idiomas::TODOS[$idioma]['pt'] : null;
  $ativos = $site->idiomasAtivos();
@endphp

@section('title', $idioma ? 'Minha página em '.$nomeIdioma : 'Minha página em outros idiomas')

@section('styles')
@parent
@include('configuracoes.assistente-estilos')
<style>
  .assistente .bandeira { flex: 0 0 auto; border-radius: 2px; box-shadow: 0 0 0 1px rgba(0,0,0,.12); }
  .assistente .idiomas-grade { grid-template-columns: repeat(auto-fill, minmax(14rem, 1fr)); }
  .assistente .escolha-idioma { display: flex; gap: .75rem; align-items: center; width: 100%; height: 100%; padding: .9rem 1rem; border: 1px solid var(--linha); border-radius: .8rem; background: #fff; text-align: left; color: inherit; }
  .assistente .escolha-idioma:hover, .assistente .escolha-idioma:focus { border-color: var(--cor); background: var(--fundo); }
  .assistente .aviso-automaticas { padding: 1rem 1.1rem; margin-bottom: 1.5rem; border-left: 4px solid var(--cor); border-radius: .5rem; background: var(--fundo); }
  .assistente .aviso-automaticas p:last-child { margin-bottom: 0; }
</style>
@endsection

@section('content')
<div class="assistente">

  <p class="mb-2">
    @if ($idioma) @include('partials.bandeira', ['codigo' => $idioma]) Versão em {{ $nomeIdioma }} · @endif
    Passo {{ $numero }} de {{ count($passos) }}
  </p>
  <ol class="passos">
    @foreach ($passos as $chave => [$nome, $url])
      <li class="{{ $loop->iteration < $numero ? 'feito' : '' }}">
        <a href="{{ $url }}" aria-label="{{ $nome }}" @if ($chave === $atual) aria-current="step" @endif>{{ $nome }}</a>
      </li>
    @endforeach
  </ol>

  @switch ($atual)
    @case ('idiomas')
      <h1>Em qual outro idioma você quer sua página?</h1>
      <p class="explica">O português é sempre o idioma principal. Cada idioma ligado ganha uma versão própria do seu site,
        com endereço próprio (por exemplo, @if ($site->endereco) <strong>{{ Str::after(route('site.idioma', [$site->endereco->slug, 'en']), '://') }}</strong> @else /seu-endereco/en @endif)
        e uma bandeira no alto, para quem visita trocar de idioma.</p>
      <div class="aviso-automaticas">
        <p><strong>As páginas automáticas existem só em português.</strong> O Lattes e os cursos de extensão
          vêm do currículo Lattes e dos sistemas da USP, que não têm tradução completa de todo o conteúdo.</p>
        <p>Nos outros idiomas, você escreve as próprias páginas, sem ligação com as do português, e monta o menu, os blocos laterais e a página inicial de cada idioma.
          A foto, o endereço e as cores são os mesmos em todos.</p>
      </div>
      @php $paginasPorIdioma = $site->todasAsPaginas()->where('idioma', '!=', 'pt')->selectRaw('idioma, count(*) as total')->groupBy('idioma')->pluck('total', 'idioma'); @endphp
      @if ($ativos)
        <h2 class="h5">Seus idiomas</h2>
        <ul class="prontas">
          @foreach ($ativos as $codigo)
            @php $total = $paginasPorIdioma[$codigo] ?? 0; @endphp
            <li>
              <span class="d-flex align-items-center" style="gap: .6rem">
                @include('partials.bandeira', ['codigo' => $codigo])
                <span>{{ App\Support\Idiomas::TODOS[$codigo]['nome'] }} <small class="text-muted">({{ App\Support\Idiomas::TODOS[$codigo]['pt'] }})</small>
                  <small class="d-block text-muted">{{ $total ? $total.' '.($total === 1 ? 'página' : 'páginas') : 'Nenhuma página ainda' }}</small></span>
              </span>
              <span class="d-flex flex-wrap" style="gap: .4rem">
                <a class="btn btn-sm btn-primary" href="{{ route('idiomas.assistente', $codigo) }}">Continuar configurando</a>
                <form method="post" action="{{ route('idiomas.desativar', $codigo) }}"
                  onsubmit="return confirm('Tirar do ar a versão em {{ App\Support\Idiomas::TODOS[$codigo]['pt'] }}? As páginas dela ficam guardadas.')">
                  @csrf <button class="btn btn-sm btn-outline-danger">Desativar</button>
                </form>
              </span>
            </li>
          @endforeach
        </ul>
      @endif
      @php $desligados = array_diff(array_keys(App\Support\Idiomas::TODOS), $ativos); @endphp
      @if ($desligados)
        <h2 class="h5 mt-4">{{ $ativos ? 'Quer configurar mais um idioma?' : 'Qual idioma você quer configurar?' }}</h2>
        <p class="text-muted small">Um de cada vez: ao escolher, o idioma é ligado e você segue para montar as páginas dele.</p>
        <div class="escolhas idiomas-grade">
          @foreach ($desligados as $codigo)
            @php $guardadas = $paginasPorIdioma[$codigo] ?? 0; @endphp
            <form method="post" action="{{ route('idiomas.ativar', $codigo) }}">
              @csrf
              <button class="escolha-idioma">
                @include('partials.bandeira', ['codigo' => $codigo])
                <span>{{ App\Support\Idiomas::TODOS[$codigo]['nome'] }} <small class="text-muted">({{ App\Support\Idiomas::TODOS[$codigo]['pt'] }})</small>
                  @if ($guardadas) <small class="d-block text-muted">{{ $guardadas }} {{ $guardadas === 1 ? 'página guardada' : 'páginas guardadas' }}</small> @endif
                </span>
              </button>
            </form>
          @endforeach
        </div>
      @endif
      @break

    @case ('paginas')
      <h1>{{ $paginas->isEmpty() ? 'Quer criar uma página em '.$nomeIdioma.'?' : 'Quer criar mais uma página em '.$nomeIdioma.'?' }}</h1>
      <p class="explica">Estas páginas são só da versão em {{ $nomeIdioma }} e não precisam ter relação com as do português.
        Escolha um assunto para começar ou escreva o título que quiser, já em {{ $nomeIdioma }}.</p>
      <p class="small text-muted mb-3"><i class="fas fa-info-circle"></i> As páginas automáticas (Lattes e cursos de extensão) ficam só na versão em português.</p>
      <div class="sugestoes">
        @foreach ($sugestoes as $titulo)
          <a href="{{ route('paginas.create', ['titulo' => $titulo, 'idioma' => $idioma, 'passo' => 'paginas']) }}">{{ $titulo }}</a>
        @endforeach
      </div>
      <form class="pagina-livre" method="get" action="{{ route('paginas.create') }}">
        <input type="hidden" name="passo" value="paginas">
        <input type="hidden" name="idioma" value="{{ $idioma }}">
        <label for="titulo-livre">Ou escreva o título que quiser:</label>
        <div class="d-flex flex-wrap" style="gap: .5rem">
          <input class="form-control" id="titulo-livre" name="titulo" maxlength="150" placeholder="Ex.: {{ implode(', ', array_slice(App\Support\Idiomas::TODOS[$idioma]['sugestoes'], 0, 3)) }}">
          <button class="btn btn-primary"><i class="fas fa-plus"></i> Criar página</button>
        </div>
      </form>
      @if ($paginas->isNotEmpty())
        <h2 class="h5">Suas páginas em {{ $nomeIdioma }}</h2>
        <ul class="prontas">
          @foreach ($paginas as $pagina)
            <li>{{ $pagina->titulo }}
              <span class="text-nowrap">
                <a class="btn btn-sm btn-outline-primary" href="{{ route('paginas.edit', ['pagina' => $pagina, 'passo' => 'paginas']) }}" aria-label="Editar {{ $pagina->titulo }}">Editar</a>
                <form class="d-inline" method="post" action="{{ route('paginas.destroy', $pagina) }}" onsubmit="return confirm('Apagar a página {{ e(addslashes($pagina->titulo)) }}?')">
                  @csrf @method('delete')
                  <input type="hidden" name="passo" value="paginas">
                  <button class="btn btn-sm btn-outline-danger" aria-label="Apagar {{ $pagina->titulo }}">Apagar</button>
                </form>
              </span>
            </li>
          @endforeach
        </ul>
      @endif
      @break

    @case ('menu')
      <h1>Como fica o menu em {{ $nomeIdioma }}?</h1>
      <p class="explica">Ponha no menu as páginas em {{ $nomeIdioma }}, na ordem que quiser. Uma página pode ficar dentro de outra, como subitem.
        Para usar outro nome no menu, escreva no campo, já em {{ $nomeIdioma }}.</p>
      @include('configuracoes.menu', ['passo' => $proximo])
      @break

    @case ('blocos')
      <h1>Quer algum bloco ao lado do texto?</h1>
      <p class="explica">É opcional. Um bloco aparece ao lado do texto em todas as páginas da versão em {{ $nomeIdioma }}: bom para contato ou horários.</p>
      @include('configuracoes.aba-blocos', ['passo' => $proximo])
      @break

    @case ('inicial')
      <h1>Qual página abre primeiro em {{ $nomeIdioma }}?</h1>
      <p class="explica">É a que as pessoas veem ao entrar na versão em {{ $nomeIdioma }}
        @if ($site->endereco) ({{ Str::after(route('site.idioma', [$site->endereco->slug, $idioma]), '://') }})@endif.
        Pode ser qualquer uma, mesmo fora do menu. Sem nenhuma, aparece só o seu nome, com a foto.</p>
      <form method="post" action="{{ route('configuracoes.menu') }}">
        @csrf @method('put')
        <input type="hidden" name="passo" value="{{ $proximo }}">
        <input type="hidden" name="idioma" value="{{ $idioma }}">
        @include('configuracoes.pagina-inicial')
        <button class="btn btn-primary">Salvar e continuar</button>
      </form>
      @break

    @case ('pronto')
      <h1>A versão em {{ $nomeIdioma }} está pronta</h1>
      <p class="explica">Quem visitar seu site vai ver a bandeira no alto da página para trocar de idioma. Você pode voltar aqui quando quiser,
        pelo botão "Configurar em outros idiomas".</p>
      @if ($site->sem_pagina)
        <p class="alert alert-warning">Sua página está desativada: nenhuma versão aparece para o público. <a href="{{ route('assistente', 'ter-pagina') }}">Ativar minha página</a></p>
      @elseif ($site->endereco)
        <a class="btn btn-success btn-lg" href="{{ route('site.idioma', [$site->endereco->slug, $idioma]) }}">@include('partials.bandeira', ['codigo' => $idioma]) Ver minha página em {{ $nomeIdioma }}</a>
      @else
        <p class="alert alert-warning">Falta escolher um endereço para que ela possa ser acessada. <a href="{{ route('assistente', 'link') }}">Escolher o endereço</a></p>
      @endif
      @break
  @endswitch

  <div class="navega">
    @if ($anterior)
      <a class="btn btn-outline-secondary" href="{{ $anterior }}">Voltar</a>
    @else
      <span></span>
    @endif
    @if ($proximoUrl && $atual !== 'idiomas')
      <a class="btn btn-outline-primary" href="{{ $proximoUrl }}">{{ $atual === 'paginas' ? 'Continuar' : 'Continuar sem mudar' }}</a>
    @elseif ($atual === 'pronto')
      <a class="btn btn-link" href="{{ route('configuracoes.idiomas') }}">Voltar para os idiomas</a>
    @endif
  </div>
</div>
@endsection

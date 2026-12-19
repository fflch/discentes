@extends('layout')

@section('title', 'Configurar minha página')

@section('styles')
@parent
@include('configuracoes.assistente-estilos')
@endsection

@section('content')
<div class="assistente">
  <p class="mb-2">Passo {{ $numero }} de {{ count($passos) }}</p>
  <ol class="passos">
    @foreach ($passos as $chave => $nome)
      <li class="{{ $loop->iteration < $numero ? 'feito' : '' }}">
        <a href="{{ route('assistente', $chave) }}" aria-label="{{ $nome }}" @if ($chave === $atual) aria-current="step" @endif>{{ $nome }}</a>
      </li>
    @endforeach
  </ol>

  @switch ($atual)
    @case ('ter-pagina')
      <h1>Você quer ter uma página?</h1>
      <p class="explica">Se não quiser, seu site inteiro fica fora do ar.</p>
      @include('configuracoes.ter-pagina', ['passo' => $proximo])
      @break

    @case ('foto')
      <h1>Quer mostrar uma foto sua?</h1>
      <p class="explica">Ela é opcional e aparece ao lado do seu nome na lista de alunos da página inicial do portal. Você pode tirar uma agora ou enviar um arquivo.</p>
      @include('configuracoes.foto', ['passo' => $proximo])
      @break

    @case ('cores')
      <h1>Quais cores combinam com você?</h1>
      <p class="explica">As cores valem para todo o seu site, e os logos acompanham.</p>
      @include('configuracoes.cores', ['passo' => $proximo])
      @break

    @case ('link')
      <h1>Qual endereço você quer divulgar?</h1>
      <p class="explica">Escolha um nome curto e fácil de lembrar, se quiser um endereço diferente do seu e-mail.</p>
      @include('configuracoes.link', ['passo' => $proximo])
      @break

    @case ('prontas')
      <h1>Quais páginas automáticas você quer no menu?</h1>
      <p class="explica">O conteúdo vem do seu currículo Lattes e dos sistemas da USP e é atualizado sozinho todos os dias. As que você não marcar ficam fora do menu,
        mas continuam abrindo pelo endereço, se você quiser divulgá-lo. A posição no menu e os blocos laterais vêm nos próximos passos.</p>
      <form method="post" action="{{ route('configuracoes.prontas') }}">
        @csrf @method('put')
        <input type="hidden" name="passo" value="{{ $proximo }}">
        <fieldset class="escolhas" aria-label="Páginas prontas no menu">
          @foreach ($prontas as $tipo => $pronta)
            <label><input type="checkbox" name="prontas[]" value="{{ $tipo }}" @checked($menuItens->contains('tipo', $tipo))>
              <span>{{ $pronta['titulo'] }} <small class="d-block text-muted">{{ $pronta['descricao'] }}</small></span></label>
          @endforeach
        </fieldset>
        <button class="btn btn-primary">Salvar e continuar</button>
      </form>
      @break

    @case ('conteudo')
      <h1>O que cada página automática mostra?</h1>
      <p class="explica">Por padrão, cada página mostra tudo o que vem do seu Lattes e dos sistemas da USP. Se não quiser algum bloco, como os projetos no Lattes,
        é só desmarcar. Também dá para mudar a ordem e deixar blocos fechados, só com o título. Pode deixar como está e voltar aqui quando quiser.</p>
      @include('configuracoes.secoes-prontas', ['passo' => $proximo])
      @break

    @case ('paginas')
      <h1>{{ $paginas->isEmpty() ? 'Quer criar uma página?' : 'Quer criar mais uma página?' }}</h1>
      <p class="explica">Escolha um assunto para começar. Na página você pode colocar texto, imagens e arquivos, e o título pode ser mudado.</p>
      <div class="sugestoes">
        @foreach ($sugestoes as $titulo)
          <a href="{{ route('paginas.create', ['titulo' => $titulo, 'passo' => 'paginas']) }}">{{ $titulo }}</a>
        @endforeach
      </div>
      <form class="pagina-livre" method="get" action="{{ route('paginas.create') }}">
        <input type="hidden" name="passo" value="paginas">
        <label for="titulo-livre">Ou escreva o título que quiser:</label>
        <div class="d-flex flex-wrap" style="gap: .5rem">
          <input class="form-control" id="titulo-livre" name="titulo" maxlength="150" placeholder="Ex.: Grupo de estudos, Publicações, Contato">
          <button class="btn btn-primary"><i class="fas fa-plus"></i> Criar página</button>
        </div>
      </form>
      @if ($paginas->isNotEmpty())
        <h2 class="h5">Suas páginas</h2>
        <ul class="prontas">
          @foreach ($paginas as $pagina)
            <li>{{ $pagina->titulo }} <a class="btn btn-sm btn-outline-primary" href="{{ route('paginas.edit', ['pagina' => $pagina, 'passo' => 'paginas']) }}" aria-label="Editar {{ $pagina->titulo }}">Editar</a></li>
          @endforeach
        </ul>
      @endif
      @break

    @case ('menu')
      <h1>Como fica o menu?</h1>
      <p class="explica">Ponha no menu as suas páginas e as automáticas, na ordem que quiser. Uma página pode ficar dentro de outra, como subitem.</p>
      @include('configuracoes.menu', ['passo' => $proximo])
      @break

    @case ('blocos')
      <h1>Quer algum bloco ao lado do texto?</h1>
      <p class="explica">É opcional. Um bloco aparece ao lado do texto em todas as páginas do site: bom para contato, links ou um resumo da sua pesquisa.</p>
      @include('configuracoes.aba-blocos', ['passo' => $proximo])
      @break

    @case ('inicial')
      <h1>Qual página abre primeiro?</h1>
      <p class="explica">É a que as pessoas veem ao entrar no seu site. Pode ser qualquer uma, mesmo fora do menu.</p>
      <form method="post" action="{{ route('configuracoes.menu') }}">
        @csrf @method('put')
        <input type="hidden" name="passo" value="{{ $proximo }}">
        @include('configuracoes.pagina-inicial')
        <button class="btn btn-primary">Salvar e continuar</button>
      </form>
      @break

    @case ('pronto')
      <h1>{{ $site->sem_pagina ? 'Sua página está desativada' : 'Sua página está pronta' }}</h1>
      <p class="explica">Você pode refazer este passo a passo quando quiser, inteiro ou só um item, pelo botão "Configurar minha página".</p>
      @if ($site->sem_pagina)
        <p>Seu site está fora do ar e o seu nome não aparece na lista de alunos. <a href="{{ route('assistente', 'ter-pagina') }}">Ativar minha página</a></p>
      @elseif ($site->endereco)
        <a class="btn btn-success btn-lg" href="{{ route('site', $site->endereco->slug) }}">Ver minha página</a>
        <p class="mt-4 mb-2">Depois, tudo isto e um pouco mais fica nas abas de "Configurar meu site":</p>
        <ul class="list-inline">
          @foreach (['geral' => 'Geral', 'paginas' => 'Minhas páginas', 'arquivos' => 'Arquivos', 'automaticas' => 'Páginas automáticas', 'menu' => 'Menu', 'blocos' => 'Blocos laterais'] as $aba => $nome)
            <li class="list-inline-item"><a href="{{ route('configuracoes') }}#aba-{{ $aba }}">{{ $nome }}</a></li>
          @endforeach
        </ul>
      @else
        <p class="alert alert-warning">Falta escolher um endereço para que ela possa ser acessada. <a href="{{ route('assistente', 'link') }}">Escolher o endereço</a></p>
      @endif
      @break
  @endswitch

  <div class="navega">
    @if ($anterior)
      <a class="btn btn-outline-secondary" href="{{ route('assistente', $anterior) }}">Voltar</a>
    @else
      <span></span>
    @endif
    @if ($proximo)
      <a class="btn btn-outline-primary" href="{{ route('assistente', $proximo) }}">{{ $atual === 'paginas' ? 'Continuar' : 'Continuar sem mudar' }}</a>
    @else
      <a class="btn btn-link" href="{{ route('configuracoes') }}">Ver todas as configurações</a>
    @endif
  </div>
</div>
@endsection

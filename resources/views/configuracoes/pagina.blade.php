@extends('layout')

@php
  // páginas em outro idioma: o mesmo formulário, em português, com o idioma no título e no endereço
  $idioma = $pagina->idioma ?? 'pt';
  $emOutro = $idioma !== 'pt' ? ' em '.App\Support\Idiomas::TODOS[$idioma]['pt'] : '';
  $voltarPara = match (true) {
      $emOutro !== '' => route('idiomas.assistente', [$idioma, 'paginas']),
      request('passo') === 'paginas' => route('assistente', 'paginas'),
      default => route('configuracoes').'#aba-paginas',
  };
@endphp

@section('title', ($pagina->exists ? 'Editar página' : 'Nova página').$emOutro)

@section('content')
<h1 class="h3">{{ $pagina->exists ? 'Editar página' : 'Nova página' }}{{ $emOutro }}</h1>
@if ($emOutro)
  <p class="text-muted">Escreva o título e o texto em {{ App\Support\Idiomas::TODOS[$idioma]['pt'] }}: é assim que a página aparece para quem visita essa versão do seu site.</p>
@endif
<form method="post" action="{{ $pagina->exists ? route('paginas.update', $pagina) : route('paginas.store') }}">
  @csrf
  @if ($pagina->exists) @method('put') @endif
  @if (request('passo') === 'paginas') <input type="hidden" name="passo" value="paginas"> @else <input type="hidden" name="aba" value="paginas"> @endif
  @if ($emOutro) <input type="hidden" name="idioma" value="{{ $idioma }}"> @endif
  <div class="form-group">
    <label for="titulo">Título</label>
    <input type="text" class="form-control" id="titulo" name="titulo" value="{{ old('titulo', $pagina->titulo) }}" maxlength="150" required>
  </div>
  @php
    // a página fica dentro do endereço do site da pessoa: o que ela divulga (link alternativo ou o do e-mail)
    $enderecoSite = auth()->user()->site()?->endereco;
    $base = ($enderecoSite ? route('site', $enderecoSite->slug) : url('/')).($emOutro ? '/'.$idioma : '').'/';
  @endphp
  <div class="form-group">
    <label for="slug">Endereço da página</label>
    {{-- como a barra de endereço do navegador: o do site, fixo, e logo depois o da página --}}
    <div class="campo-endereco">
      <span class="prefixo" title="Endereço do seu site">{{ preg_replace('#^https?://#', '', $base) }}</span>
      <input type="text" id="slug" name="slug" value="{{ old('slug', $pagina->slug) }}" maxlength="100"
        aria-describedby="slug-ajuda slug-completo" placeholder="minha-pagina" autocomplete="off" spellcheck="false">
    </div>
    <small class="text-muted d-block mt-1" id="slug-ajuda">É uma página dentro do seu site{{ $emOutro ? ', na versão em '.App\Support\Idiomas::TODOS[$idioma]['pt'] : '' }}. {{ in_array($idioma, App\Support\Idiomas::SEM_LATINAS, true) ? 'Escreva com letras sem acento, números e hífen (por exemplo, research): o título não serve, por não ter letras latinas.' : 'Deixe em branco para usar o título.' }}</small>
    <small class="d-block" id="slug-completo" aria-live="polite"></small>
  </div>
  <style>
    .campo-endereco { display: flex; align-items: stretch; max-width: 48rem; border: 1px solid #ced4da; border-radius: .25rem; background: #fff; overflow: hidden; }
    .campo-endereco:focus-within { border-color: var(--fflch-blue); box-shadow: 0 0 0 1px var(--fflch-blue); }
    .campo-endereco .prefixo { display: flex; align-items: center; padding: .375rem .1rem .375rem .75rem; color: var(--fflch-muted, #5f6368); background: var(--fflch-blue-50, #f4f4f2); white-space: nowrap; }
    .campo-endereco input { flex: 1; min-width: 8rem; padding: .375rem .75rem .375rem .25rem; border: 0; outline: 0; color: var(--fflch-ink, #24272b); background: transparent; }
    @media (max-width: 575px) {
      .campo-endereco { flex-wrap: wrap; }
      .campo-endereco .prefixo { flex: 1 0 100%; white-space: normal; overflow-wrap: anywhere; padding-bottom: .1rem; font-size: .9rem; }
      .campo-endereco input { padding-left: .75rem; }
    }
  </style>
  <script>
    // mostra o endereço completo enquanto a pessoa digita, com as mesmas trocas do servidor (Str::slug)
    (() => {
      const base = @json($base), slug = document.getElementById('slug'), titulo = document.getElementById('titulo'), saida = document.getElementById('slug-completo');
      const limpar = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '').slice(0, 100);
      const mostrar = () => {
        const final = limpar(slug.value || titulo.value);
        saida.innerHTML = '';
        if (final) saida.append('Vai ficar: ', Object.assign(document.createElement('strong'), { textContent: base + final }));
      };
      slug.addEventListener('input', mostrar);
      titulo.addEventListener('input', mostrar);
      mostrar();
    })();
  </script>
  @include('configuracoes.editor', ['conteudo' => $pagina->conteudo])
  <div class="form-group form-check">
    <input type="checkbox" class="form-check-input" id="no_menu" name="no_menu" value="1"
      @checked(session()->hasOldInput() ? old('no_menu') : $noMenu)>
    <label class="form-check-label" for="no_menu">Mostrar no menu</label>
  </div>
  <div class="form-group">
    <label for="lateral">Bloco lateral</label>
    <select class="form-control" id="lateral" name="lateral" style="max-width: 20rem">
      <option value="">Não mostrar em bloco lateral</option>
      @foreach (App\Models\Pagina::LATERAIS as $lado => $nome)
        <option value="{{ $lado }}" @selected(old('lateral', $pagina->lateral) === $lado)>{{ $nome }}</option>
      @endforeach
    </select>
    <small class="text-muted">O conteúdo aparece ao lado do texto em todo o seu site{{ $emOutro ? ' em '.App\Support\Idiomas::TODOS[$idioma]['pt'] : '' }}. Bom para textos curtos, como contato e horários.</small>
  </div>
  <button class="btn btn-primary">Salvar</button>
  <a class="btn btn-link" href="{{ $voltarPara }}">Cancelar</a>
</form>
@endsection

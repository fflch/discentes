{{--
  Itens e subitens do menu, dentro de um formulário que vai para configuracoes.menu.
  Arrastar pela alça muda a ordem; arrastar para a direita põe o item dentro do de cima. As setas fazem o mesmo, pelo teclado.
--}}
<style>
  .itens-menu { list-style: none; margin: 0 0 1rem; padding: 0; }
  .itens-menu li { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; padding: .5rem; margin-bottom: .4rem; border: 1px solid #dee2e6; border-radius: .5rem; background: #fff; }
  .itens-menu .subitem { margin-left: 2.5rem; border-left: 3px solid var(--fflch-blue, #062b6f); }
  .itens-menu li[data-alvo=grupo] { background: var(--fflch-blue-50, #f6f4ef); }
  .itens-menu .arrastar { cursor: grab; padding: .25rem .4rem; color: var(--fflch-muted, #5f6368); touch-action: none; }
  .itens-menu .lugar { height: 2.9rem; border: 2px dashed var(--fflch-blue, #062b6f); background: transparent; }
  .itens-menu .lugar.subitem { margin-left: 2.5rem; }
  .itens-menu .ui-sortable-helper { box-shadow: 0 .5rem 1rem rgba(0,0,0,.15); cursor: grabbing; }
  .itens-menu .nome { flex: 1 1 12rem; width: auto; min-width: 0; }
  .itens-menu .origem { flex: 0 1 14rem; overflow-wrap: anywhere; }
  .itens-menu .subitem .entra, .itens-menu li:not(.subitem) .sai, .itens-menu li:first-child .entra, .itens-menu li[data-alvo=grupo] .entra { visibility: hidden; }
  .acrescentar-menu { padding: 1rem; margin-bottom: 1.5rem; border: 1px solid var(--fflch-line, #e4e2dd); border-radius: .75rem; background: var(--fflch-blue-50, #f6f4ef); }
  .grupo-opcoes { display: flex; flex-wrap: wrap; align-items: baseline; gap: .5rem 1rem; }
  .grupo-opcoes + .grupo-opcoes { margin-top: .75rem; }
  .grupo-opcoes .rotulo { flex: 0 0 10rem; font-size: .85rem; font-weight: 600; color: var(--fflch-muted, #5f6368); }
  .acrescentar { display: flex; flex-wrap: wrap; gap: .5rem; flex: 1 1 20rem; }
  .acrescentar .btn { background: #fff; }
  .acrescentar .btn:not(:disabled):hover { background: var(--fflch-blue); }
  .acrescentar .btn .ja { display: none; }
  .acrescentar .btn:disabled .ja { display: inline; }
  @media (max-width: 575px) { .grupo-opcoes .rotulo { flex-basis: 100%; } }
  @media (max-width: 767px) { .itens-menu .subitem { margin-left: 1.25rem; } .itens-menu .btn { padding: .5rem .85rem; } }
</style>
@php
  // depois de um erro de validação, volta o que a pessoa tinha montado
  $titulos = collect($prontas)->map(fn ($p) => $p['titulo'])
      ->union($paginas->mapWithKeys(fn ($p) => ['pagina:'.$p->id => $p->titulo]));
  $linhas = old('com_menu')
      ? collect(old('itens', []))->map(fn ($i) => ['alvo' => $i['alvo'] ?? '', 'titulo' => $i['titulo'] ?? '', 'subitem' => (bool) ($i['subitem'] ?? false),
          'padrao' => $titulos[$i['alvo'] ?? ''] ?? App\Support\PaginasProntas::TODAS[$i['alvo'] ?? '']['titulo'] ?? ''])->values()
      : $menuItens->where('pai_id', null)->flatMap(fn ($i) => [$i, ...$menuItens->where('pai_id', $i->id)])
          ->map(fn ($i) => ['alvo' => $i->alvo(), 'titulo' => $i->titulo, 'subitem' => $i->pai_id !== null, 'padrao' => $i->tituloPadrao()])->values();
  $noMenu = $linhas->pluck('alvo')->all();
@endphp
@if ($errors->has('itens*')) <p class="alert alert-danger">{{ $errors->first('itens*') }}</p> @endif
<input type="hidden" name="com_menu" value="1">
<p class="text-muted">Arraste pela alça <i class="fas fa-grip-vertical"></i> para mudar a ordem. Arraste para a direita para pôr um item dentro do de cima,
  e para a esquerda para tirá-lo de lá. Pelo teclado, use as setas. Para usar outro nome no menu, escreva no campo; em branco, vale o título da página.</p>
<ul class="itens-menu" id="itens-menu">
  @foreach ($linhas as $linha)
    @include('configuracoes.menu-item', ['n' => $loop->index] + $linha)
  @endforeach
</ul>
{{-- O que dá para pôr no menu: as páginas da pessoa e as automáticas. O que já está nele fica apagado, para se ver que existe. --}}
@php
  $grupos = [
      'Suas páginas' => $paginas->sortBy('titulo', SORT_NATURAL | SORT_FLAG_CASE)->mapWithKeys(fn ($p) => ['pagina:'.$p->id => ['titulo' => $p->titulo, 'motivo' => null]]),
  ];
  // nos outros idiomas não há páginas automáticas
  if (($idioma ?? 'pt') === 'pt') {
      $grupos['Páginas automáticas'] = collect(App\Support\PaginasProntas::TODAS)->mapWithKeys(fn ($p, $tipo) => [$tipo => [
          'titulo' => $p['titulo'],
          'motivo' => isset($prontas[$tipo]) ? null : 'ainda sem dados',
      ]]);
  }
@endphp
<div class="acrescentar-menu" id="acrescentar">
  <h3 class="h6 mb-2">Acrescentar ao menu</h3>
  @foreach ($grupos as $nomeGrupo => $opcoes)
    <div class="grupo-opcoes">
      <span class="rotulo">{{ $nomeGrupo }}</span>
      <div class="acrescentar">
        @forelse ($opcoes as $alvo => $o)
          @if ($o['motivo'])
            <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="{{ Str::ucfirst($o['motivo']) }}">{{ $o['titulo'] }} <small>({{ $o['motivo'] }})</small></button>
          @else
            <button type="button" class="btn btn-sm btn-outline-primary" data-alvo="{{ $alvo }}" data-titulo="{{ $o['titulo'] }}" @disabled(in_array($alvo, $noMenu, true))>
              <span class="acao">{{ in_array($alvo, $noMenu, true) ? '✓' : '+' }}</span> {{ $o['titulo'] }}<small class="ja"> (no menu)</small>
            </button>
          @endif
        @empty
          <span class="text-muted small">Nenhuma ainda. <a href="{{ route('paginas.create', ($idioma ?? 'pt') === 'pt' ? [] : ['idioma' => $idioma, 'passo' => 'paginas']) }}">Criar uma página</a></span>
        @endforelse
      </div>
    </div>
  @endforeach
  <div class="grupo-opcoes">
    <span class="rotulo">Outros</span>
    <div class="acrescentar">
      <button type="button" class="btn btn-sm btn-outline-secondary" data-alvo="grupo" data-titulo="">+ Título para agrupar subitens</button>
    </div>
  </div>
</div>
<template id="modelo-item">@include('configuracoes.menu-item', ['n' => '__N__', 'alvo' => '', 'titulo' => '', 'subitem' => false, 'padrao' => ''])</template>

@section('javascripts_bottom')
@parent
<script>
  (function () {
    const lista = $('#itens-menu');
    let n = lista.children().length;
    // um item e os subitens que vêm logo depois dele andam juntos
    const bloco = li => li.add(li.hasClass('subitem') ? [] : li.nextUntil(':not(.subitem)'));
    const nivel = (li, sub) => li.toggleClass('subitem', sub).find('.nivel').val(sub ? 1 : 0);
    // o primeiro item e os títulos de grupo nunca são subitens
    const arrumar = () => lista.children().each((i, li) => { if (i === 0 || li.dataset.alvo === 'grupo') nivel($(li), false); });

    // Arrastar: o deslocamento para os lados decide se vira subitem
    let filhos = $(), sub = false;
    lista.sortable({
      handle: '.arrastar', placeholder: 'lugar', tolerance: 'pointer',
      start(e, ui) {
        filhos = ui.item.hasClass('subitem') ? $() : ui.item.nextUntil(':not(.subitem)').hide();
        sub = ui.item.hasClass('subitem');
        ui.placeholder.toggleClass('subitem', sub);
        lista.sortable('refreshPositions');
      },
      sort(e, ui) {
        const dx = ui.position.left - ui.originalPosition.left;
        sub = ui.item.attr('data-alvo') !== 'grupo' && ui.placeholder.index() > 0 && (ui.item.hasClass('subitem') ? dx > -40 : dx > 40);
        ui.placeholder.toggleClass('subitem', sub);
      },
      stop(e, ui) {
        nivel(ui.item, sub);
        filhos.insertAfter(ui.item).show(); // se o item virou subitem, os dele ficam ao lado
        filhos = $();
        arrumar();
      },
    });

    lista.on('click', '.sobe', function () {
      const li = $(this).closest('li');
      if (li.hasClass('subitem')) {
        if (li.prev().index() > 0) li.prev().before(li);
      } else {
        li.prevAll(':not(.subitem)').first().before(bloco(li));
      }
      arrumar();
      this.focus();
    });
    lista.on('click', '.desce', function () {
      const li = $(this).closest('li');
      if (li.hasClass('subitem')) {
        li.next().after(li);
      } else {
        const proximo = li.nextAll(':not(.subitem)').first();
        if (proximo.length) bloco(proximo).last().after(bloco(li));
      }
      arrumar();
      this.focus();
    });
    lista.on('click', '.entra', function () { nivel($(this).closest('li'), true); $(this).siblings('.sai').focus(); });
    lista.on('click', '.sai', function () { nivel($(this).closest('li'), false); $(this).siblings('.entra').focus(); });
    lista.on('click', '.tira', function () {
      const li = $(this).closest('li');
      nivel(bloco(li).not(li), false);
      liberar(li.attr('data-alvo'), true);
      li.remove();
      arrumar();
    });
    // a opção de uma página que já está no menu fica apagada, com ✓
    const liberar = (alvo, livre) => $('#acrescentar button').filter((i, b) => b.dataset.alvo === alvo)
      .prop('disabled', !livre).find('.acao').text(livre ? '+' : '✓');
    $('#acrescentar').on('click', 'button[data-alvo]', function () {
      const { alvo, titulo } = this.dataset;
      const li = $($('#modelo-item').html().replace(/__N__/g, n++).trim());
      li.attr('data-alvo', alvo).find('.alvo').val(alvo);
      li.find('.nome').attr('placeholder', alvo === 'grupo' ? 'Nome do título' : titulo).prop('required', alvo === 'grupo');
      li.find('.origem').text(alvo === 'grupo' ? 'Título sem página' : titulo);
      lista.append(li);
      if (alvo !== 'grupo') liberar(alvo, false);
      li.find('.nome').focus();
    });
  })();
</script>
@endsection

{{--
  Blocos de uma página automática: desmarcar tira o bloco; arrastar pela alça (ou usar as setas) muda a ordem;
  Aberto/Fechado escolhe se o bloco já vem aberto ou só com o título, para o visitante abrir.
  Recebe $site e $tipo; os campos vão num formulário para configuracoes.secoes. Usado na aba "Páginas automáticas" e no passo a passo.
--}}
@php
  $todas = App\Support\PaginasProntas::secoesDe($tipo);
  $visiveis = $site->secoes($tipo);
  $fechadas = $site->fechadas($tipo);
  // as escondidas ficam no lugar em que estavam na ordem escolhida
  $ordem = App\Support\PaginasProntas::secoes($tipo, [$tipo => ['ordem' => ($site->secoes_prontas ?? [])[$tipo]['ordem'] ?? []]]);
@endphp
<ul class="lista-secoes" data-padrao="{{ implode(',', array_keys($todas)) }}" aria-label="Blocos de {{ App\Support\PaginasProntas::TODAS[$tipo]['titulo'] }}">
  @foreach ($ordem as $chave)
    @php $id = 'secao-'.$tipo.'-'.$chave; $mostra = in_array($chave, $visiveis, true); @endphp
    <li data-chave="{{ $chave }}" @class(['oculta' => ! $mostra])>
      <span class="arrastar" aria-hidden="true"><i class="fas fa-grip-vertical"></i></span>
      <input type="hidden" name="secoes[{{ $tipo }}][ordem][]" value="{{ $chave }}">
      <label for="{{ $id }}"><input type="checkbox" id="{{ $id }}" name="secoes[{{ $tipo }}][mostrar][]" value="{{ $chave }}" @checked($mostra)> {{ $todas[$chave] }}</label>
      @if (App\Support\PaginasProntas::recolhe($tipo, $chave))
        @php $fechado = in_array($chave, $fechadas, true); @endphp
        <span class="estado" role="radiogroup" aria-label="{{ $todas[$chave] }}: aberto ou fechado na página">
          <input type="radio" id="{{ $id }}-aberto" name="secoes[{{ $tipo }}][estado][{{ $chave }}]" value="aberto" @checked(! $fechado)>
          <label for="{{ $id }}-aberto" title="Já vem aberto"><i class="fas fa-chevron-down" aria-hidden="true"></i> Aberto</label>
          <input type="radio" id="{{ $id }}-fechado" name="secoes[{{ $tipo }}][estado][{{ $chave }}]" value="fechado" @checked($fechado)>
          <label for="{{ $id }}-fechado" title="Só o título: o visitante clica para abrir"><i class="fas fa-chevron-right" aria-hidden="true"></i> Fechado</label>
        </span>
      @else
        <span class="estado sempre" title="Este bloco não fecha">Sempre aberto</span>
      @endif
      <button type="button" class="btn btn-sm btn-outline-secondary subir" aria-label="Subir {{ $todas[$chave] }}"><i class="fas fa-arrow-up"></i></button>
      <button type="button" class="btn btn-sm btn-outline-secondary descer" aria-label="Descer {{ $todas[$chave] }}"><i class="fas fa-arrow-down"></i></button>
    </li>
  @endforeach
</ul>
<div class="acoes-secoes">
  <button type="button" class="btn btn-sm btn-link px-0 restaurar">Voltar ao padrão: tudo aberto, na ordem original</button>
  <span>
    <button type="button" class="btn btn-sm btn-link px-0 todos" data-estado="aberto">Abrir todos</button> ·
    <button type="button" class="btn btn-sm btn-link px-0 todos" data-estado="fechado">Fechar todos</button>
  </span>
</div>

@once
<style>
  .lista-secoes { list-style: none; margin: 0 0 .75rem; padding: 0; }
  .lista-secoes li { display: flex; align-items: center; gap: .5rem; padding: .35rem .5rem; margin-bottom: .35rem; border: 1px solid #dee2e6; border-radius: .5rem; background: #fff; }
  .lista-secoes li.oculta label { color: var(--fflch-muted, #5f6368); text-decoration: line-through; }
  .lista-secoes .arrastar { cursor: grab; padding: .25rem .4rem; color: var(--fflch-muted, #5f6368); touch-action: none; }
  .lista-secoes label { flex: 1; min-width: 0; margin: 0; display: flex; align-items: center; gap: .5rem; cursor: pointer; overflow-wrap: anywhere; }
  .lista-secoes .btn { padding: .1rem .45rem; }
  .lista-secoes li:first-child .subir, .lista-secoes li:last-child .descer { visibility: hidden; }
  .lista-secoes .lugar { height: 2.6rem; border: 2px dashed var(--fflch-blue, #062b6f); background: transparent; }
  .lista-secoes .ui-sortable-helper { box-shadow: 0 .5rem 1rem rgba(0,0,0,.15); cursor: grabbing; }
  /* Aberto | Fechado: duas metades de uma pílula; a escolhida fica cheia */
  .lista-secoes .estado { flex: 0 0 11.5rem; display: grid; grid-template-columns: 1fr 1fr; padding: 2px; border: 1px solid #dee2e6; border-radius: 2rem; background: #f4f5f7; font-size: .8rem; }
  .lista-secoes .estado input { position: absolute; opacity: 0; width: 1px; height: 1px; pointer-events: none; }
  .lista-secoes .estado label { flex: none; justify-content: center; gap: .35rem; padding: .2rem .5rem; border-radius: 2rem; color: var(--fflch-muted, #5f6368); white-space: nowrap; transition: background-color .15s, color .15s, box-shadow .15s; }
  .lista-secoes .estado label i { font-size: .7rem; }
  .lista-secoes .estado label:hover { color: var(--fflch-blue, #062b6f); }
  .lista-secoes .estado input:checked + label { background: var(--fflch-blue, #062b6f); color: #fff; box-shadow: 0 1px 2px rgba(0,0,0,.2); }
  .lista-secoes .estado input:focus-visible + label { outline: 2px solid var(--fflch-accent, #fcb421); outline-offset: 1px; }
  .lista-secoes .estado.sempre { display: block; border-style: dashed; background: transparent; text-align: center; padding: .2rem .5rem; color: var(--fflch-muted, #5f6368); }
  .lista-secoes li.oculta .estado { opacity: .35; pointer-events: none; }
  .lista-secoes li.oculta .estado label { text-decoration: none; }
  .acoes-secoes { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0 1rem; color: var(--fflch-muted, #5f6368); }
  @media (max-width: 30rem) {
    .lista-secoes li { flex-wrap: wrap; }
    .lista-secoes .estado { order: 5; flex-basis: 100%; margin-left: 2rem; }
  }
</style>
@section('javascripts_bottom')
@parent
<script>
  (function () {
    $('.lista-secoes').sortable({ handle: '.arrastar', axis: 'y', placeholder: 'lugar', tolerance: 'pointer' });
    $(document).on('change', '.lista-secoes input[type=checkbox]', function () { $(this).closest('li').toggleClass('oculta', !this.checked); });
    $(document).on('click', '.lista-secoes .subir, .lista-secoes .descer', function () {
      const li = $(this).closest('li');
      if ($(this).hasClass('subir')) li.prev().before(li); else li.next().after(li);
      this.focus();
    });
    $(document).on('click', '.restaurar', function () {
      const lista = $(this).closest('.acoes-secoes').prevAll('.lista-secoes').first();
      String(lista.data('padrao')).split(',').forEach(c => lista.append(lista.children('[data-chave="' + c + '"]')));
      lista.find('input[type=checkbox]').prop('checked', true).trigger('change');
      lista.find('.estado input[value=aberto]').prop('checked', true);
    });
    $(document).on('click', '.acoes-secoes .todos', function () {
      $(this).closest('.acoes-secoes').prevAll('.lista-secoes').first().find('.estado input[value=' + $(this).data('estado') + ']').prop('checked', true);
    });
  })();
</script>
@endsection
@endonce

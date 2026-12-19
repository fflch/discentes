{{--
  Aba "Blocos laterais": um desenho da página, com a coluna da esquerda, o texto e a da direita.
  Arrastar uma página (própria ou automática) para uma coluna a põe ali, em todas as páginas do site; a ordem na coluna é a ordem dos blocos.
  Sem arrastar, o campo de cada cartão faz o mesmo.
--}}
<style>
  .blocos-desenho { display: grid; gap: 1rem; grid-template-columns: 1fr; margin-bottom: 1rem; }
  @media (min-width: 992px) { .blocos-desenho { grid-template-columns: 15rem minmax(0, 1fr) 15rem; } }
  .blocos-desenho .coluna, .blocos-fora { min-height: 6rem; padding: .75rem; border: 2px dashed var(--fflch-line, #e4e2dd); border-radius: .75rem; background: #fff; }
  .blocos-desenho h3, .blocos-fora h3 { font-size: .85rem; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; color: var(--fflch-muted, #5f6368); margin: 0 0 .5rem; }
  .blocos-desenho .texto { display: grid; place-items: center; min-height: 10rem; border-radius: .75rem; background: var(--fflch-blue-50, #eef2fa); color: var(--fflch-muted, #5f6368); text-align: center; padding: 1rem; }
  .blocos-lista { list-style: none; margin: 0; padding: 0; min-height: 3rem; }
  .blocos-fora .blocos-lista { display: flex; flex-wrap: wrap; gap: .5rem; flex: 1 1 20rem; min-height: 2.75rem; }
  .grupo-fora { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem 1rem; }
  .grupo-fora + .grupo-fora { margin-top: .6rem; }
  .grupo-fora .rotulo { flex: 0 0 10rem; font-size: .85rem; font-weight: 600; color: var(--fflch-muted, #5f6368); }
  .cartao-bloco.automatica { border-style: dashed; }
  @media (max-width: 575px) { .grupo-fora .rotulo { flex-basis: 100%; } }
  .cartao-bloco { display: flex; align-items: center; gap: .4rem; padding: .45rem .5rem; margin-bottom: .4rem; border: 1px solid #dee2e6; border-radius: .5rem; background: #fff; cursor: grab; }
  .blocos-fora .cartao-bloco { margin-bottom: 0; }
  .cartao-bloco .titulo { flex: 1; min-width: 0; overflow-wrap: anywhere; font-weight: 500; }
  .cartao-bloco select { width: auto; flex: 0 0 auto; }
  .cartao-bloco i { color: var(--fflch-muted, #5f6368); }
  .lugar-bloco { height: 2.6rem; margin-bottom: .4rem; border: 2px dashed var(--fflch-blue, #062b6f); border-radius: .5rem; }
  .ui-sortable-helper.cartao-bloco { box-shadow: 0 .5rem 1rem rgba(0,0,0,.15); cursor: grabbing; }
</style>
@empty ($passo)
@include('configuracoes.ajuda', ['texto' => 'Um bloco lateral é uma caixa ao lado do texto que aparece em todas as páginas do site. Bom para o que deve estar sempre à vista.', 'dicas' => [
    'Arraste uma página para a coluna da esquerda ou da direita. A ordem dentro da coluna é a ordem em que os blocos aparecem. Sem arrastar, use o campo de cada cartão.',
    'Páginas suas mostram o texto inteiro: prefira textos curtos, como contato, horário de atendimento ou um aviso.',
    'Páginas automáticas, como o Lattes, mostram um resumo com um link para a página inteira.',
    'Um bloco não aparece na própria página dele. No celular, os blocos ficam abaixo do texto.',
    'Uma página pode estar ao mesmo tempo no menu e num bloco.',
]])
@endempty
@php
  // todas as opções, próprias e automáticas, com lado e ordem; as automáticas sem dados não entram
  $emBloco = collect($site->blocos_prontos ?? [])->keyBy('tipo');
  $cartoes = $paginas->map(fn ($p) => ['alvo' => 'pagina:'.$p->id, 'titulo' => $p->titulo, 'lado' => $p->lateral, 'ordem' => $p->ordem, 'automatica' => false])
      ->concat(collect($prontas)->map(fn ($p, $tipo) => ['alvo' => $tipo, 'titulo' => $p['titulo'], 'lado' => $emBloco[$tipo]['lado'] ?? null,
          'ordem' => $emBloco[$tipo]['ordem'] ?? PHP_INT_MAX, 'automatica' => true])->values())
      ->sortBy('ordem')->values();
  $porLado = $cartoes->groupBy(fn ($c) => $c['lado'] ?? '');
  $fora = $porLado->get('', collect())->groupBy(fn ($c) => $c['automatica'] ? 'Páginas automáticas' : 'Suas páginas');
@endphp
@if ($cartoes->isEmpty())
  <p>Crie uma página {{ isset($passo) ? 'no passo "Suas páginas"' : 'na aba "Minhas páginas"' }} para usá-la como bloco.</p>
@else
  <form method="post" action="{{ route('configuracoes.menu') }}" id="form-blocos">
    @csrf @method('put')
    @isset ($passo) <input type="hidden" name="passo" value="{{ $passo }}"> @else <input type="hidden" name="aba" value="blocos"> @endisset
    @if (($idioma ?? 'pt') !== 'pt') <input type="hidden" name="idioma" value="{{ $idioma }}"> @endif
    {{-- a ordem dos campos no formulário é a ordem dos blocos --}}
    <div class="blocos-desenho">
      @foreach (['esquerda' => 'Coluna da esquerda', '' => null, 'direita' => 'Coluna da direita'] as $lado => $nome)
        @if ($nome)
          <div class="coluna">
            <h3>{{ $nome }}</h3>
            <ul class="blocos-lista" data-lado="{{ $lado }}">
              @foreach ($porLado->get($lado, []) as $cartao) @include('configuracoes.bloco-cartao') @endforeach
            </ul>
          </div>
        @else
          <div class="texto"><span><i class="fas fa-align-left fa-2x d-block mb-2"></i>Texto da página que estiver aberta</span></div>
        @endif
      @endforeach
    </div>
    <div class="blocos-fora mb-3">
      <h3>Fora dos blocos: arraste para uma coluna</h3>
      {{-- nos outros idiomas não há páginas automáticas --}}
      @foreach (($idioma ?? 'pt') === 'pt' ? ['Suas páginas', 'Páginas automáticas'] : ['Suas páginas'] as $grupo)
        <div class="grupo-fora">
          <span class="rotulo">{{ $grupo }}</span>
          <ul class="blocos-lista" data-lado="" data-grupo="{{ $grupo === 'Páginas automáticas' ? 'automatica' : 'propria' }}">
            @foreach ($fora->get($grupo, []) as $cartao) @include('configuracoes.bloco-cartao') @endforeach
          </ul>
          @if ($grupo === 'Páginas automáticas' && ! $prontas)
            <span class="text-muted small">Nenhuma tem dados para você ainda.</span>
          @elseif ($grupo === 'Suas páginas' && $paginas->isEmpty())
            <span class="text-muted small">Nenhuma ainda.</span>
          @endif
        </div>
      @endforeach
      @if (($idioma ?? 'pt') === 'pt')<small class="text-muted d-block mt-2">Uma página automática no bloco, como o Lattes, mostra um resumo com um link para a página inteira.</small>@endif
    </div>
    <button class="btn btn-primary">{{ isset($passo) ? 'Salvar e continuar' : 'Salvar blocos' }}</button>
  </form>
@endif

@section('javascripts_bottom')
@parent
<script>
  (function () {
    const listas = $('#form-blocos .blocos-lista');
    // a ordem dos campos no formulário é a ordem dos blocos; o campo de cada cartão diz a coluna
    listas.sortable({
      connectWith: '#form-blocos .blocos-lista', placeholder: 'lugar-bloco', tolerance: 'pointer', cancel: 'select,option',
      receive(e, ui) {
        // fora dos blocos, cada cartão volta para o grupo dele
        if ($(this).data('lado') === '') ui.item.appendTo(grupoDe(ui.item));
        ui.item.find('select').val($(this).data('lado'));
      },
    });
    const grupoDe = li => listas.filter((i, l) => $(l).data('lado') === '' && $(l).data('grupo') === li.data('grupo'));
    listas.on('change', 'select', function () {
      const li = $(this).closest('li');
      (this.value === '' ? grupoDe(li) : listas.filter((i, l) => $(l).data('lado') === this.value)).append(li);
      this.focus();
    });
  })();
</script>
@endsection

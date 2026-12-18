{{-- Escolha da paleta, com prévia na própria tela. No passo a passo recebe $passo: para onde ir depois de salvar. --}}
@php
  $emUso = isset(App\Support\Paleta::TODAS[$site->paleta]) ? $site->paleta : App\Support\Paleta::PADRAO;
@endphp
<style>
  .cores { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(10.5rem, 45%), 1fr)); gap: .75rem; border: 0; margin: 0 0 1.25rem; padding: 0; }
  .cores label { position: relative; margin: 0; cursor: pointer; }
  .cores input { position: absolute; opacity: 0; }
  .cores .amostra { display: block; overflow: hidden; border: 2px solid var(--fflch-line); border-radius: .8rem; background: #fff; }
  .cores .faixas { display: grid; grid-template-columns: 3fr 1fr 2fr; height: 3.5rem; }
  .cores .nome { display: block; padding: .55rem .8rem; font-weight: 500; color: var(--fflch-ink); }
  .cores label:hover .amostra { border-color: var(--fflch-muted); }
  .cores input:checked + .amostra { border-color: var(--fflch-blue); box-shadow: 0 0 0 1px var(--fflch-blue); }
  .cores input:checked + .amostra .nome::after { content: " \2713"; font-weight: 700; color: var(--fflch-blue); }
  .cores input:focus-visible + .amostra { outline: 3px solid var(--fflch-accent); outline-offset: 2px; }
</style>
<form method="post" action="{{ route('configuracoes.cores') }}">
  @csrf @method('put')
  @isset ($passo) <input type="hidden" name="passo" value="{{ $passo }}"> @endisset
  <fieldset class="cores" id="cores" aria-label="Cores do site">
    @foreach (App\Support\Paleta::TODAS as $chave => $p)
      <label>
        <input type="radio" name="paleta" value="{{ $chave }}" data-cores="{{ json_encode($p) }}" @checked($chave === $emUso)>
        <span class="amostra">
          <span class="faixas" aria-hidden="true">
            <span style="background: {{ $p['cor'] }}"></span><span style="background: {{ $p['destaque'] }}"></span><span style="background: {{ $p['fundo'] }}"></span>
          </span>
          <span class="nome">{{ $p['nome'] }}</span>
        </span>
      </label>
    @endforeach
  </fieldset>
  <p class="text-muted">Esta tela e os logos mudam de cor na hora, para você ver como fica. Salve para valer no seu site.</p>
  <button class="btn btn-primary">{{ isset($passo) ? 'Salvar e continuar' : 'Salvar cores' }}</button>
</form>
<script>
  document.getElementById('cores').addEventListener('change', e => {
    const p = JSON.parse(e.target.dataset.cores);
    const estilo = document.documentElement.style;
    estilo.setProperty('--fflch-blue', p.cor);
    estilo.setProperty('--fflch-blue-600', p.escura);
    estilo.setProperty('--fflch-blue-800', p.escura);
    estilo.setProperty('--fflch-blue-50', p.fundo);
    estilo.setProperty('--fflch-accent', p.destaque);
    estilo.setProperty('--fflch-menu', p.cor + '12'); // como em partials/paleta: a cor quase transparente
  });
</script>

{{-- Passo a passo: o que cada página automática mostra, todas num formulário só. Recebe $site, $prontas e $passo. --}}
<style>
  .secoes-prontas details { border: 1px solid var(--fflch-line, #e4e2dd); border-radius: .75rem; margin-bottom: .75rem; background: #fff; }
  .secoes-prontas summary { display: flex; flex-wrap: wrap; align-items: baseline; gap: .25rem .75rem; padding: .85rem 1rem; cursor: pointer; font-weight: 600; color: var(--fflch-blue, #062b6f); }
  .secoes-prontas summary small { font-weight: 400; color: var(--fflch-muted, #5f6368); }
  .secoes-prontas .corpo { padding: 0 1rem 1rem; max-width: 38rem; }
</style>
<form method="post" action="{{ route('configuracoes.secoes') }}" class="secoes-prontas" id="form-secoes">
  @csrf @method('put')
  <input type="hidden" name="passo" value="{{ $passo }}">
  <p class="text-muted">Desmarque o que não quer mostrar. Arraste pela alça <i class="fas fa-grip-vertical"></i>, ou use as setas, para mudar a ordem.
    Em <strong>Fechado</strong>, o bloco aparece só com o título, e o visitante clica para abrir. Um bloco sem dados para você não aparece na página, mesmo marcado.</p>
  @foreach ($prontas as $tipo => $pronta)
    <details @if (isset($site->secoes_prontas[$tipo]) || $loop->first) open @endif>
      <summary>{{ $pronta['titulo'] }} <small>{{ App\Support\PaginasProntas::resumo($tipo, $site->secoes_prontas) }}</small></summary>
      <div class="corpo">@include('configuracoes.secoes-lista')</div>
    </details>
  @endforeach
  <button class="btn btn-primary">Salvar e continuar</button>
</form>

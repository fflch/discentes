{{-- Uma linha do menu. É também o modelo (<template>) que o script copia ao acrescentar um item. --}}
<li class="{{ $subitem ? 'subitem' : '' }}" data-alvo="{{ $alvo }}">
  <input type="hidden" name="itens[{{ $n }}][alvo]" value="{{ $alvo }}" class="alvo">
  <input type="hidden" name="itens[{{ $n }}][subitem]" value="{{ $subitem ? 1 : 0 }}" class="nivel">
  <span class="arrastar" title="Arraste para mudar a ordem; para a direita, vira subitem" aria-hidden="true"><i class="fas fa-grip-vertical"></i></span>
  <span class="botoes">
    <button type="button" class="btn btn-sm btn-light sobe" aria-label="Subir" title="Subir">&uarr;</button>
    <button type="button" class="btn btn-sm btn-light desce" aria-label="Descer" title="Descer">&darr;</button>
    <button type="button" class="btn btn-sm btn-light entra" aria-label="Tornar subitem do item de cima" title="Tornar subitem do item de cima">&rarr;</button>
    <button type="button" class="btn btn-sm btn-light sai" aria-label="Deixar de ser subitem" title="Deixar de ser subitem">&larr;</button>
  </span>
  <input type="text" class="form-control form-control-sm nome" name="itens[{{ $n }}][titulo]" value="{{ $titulo }}" maxlength="100"
    placeholder="{{ $padrao }}" aria-label="Nome no menu" @required($alvo === 'grupo')>
  <small class="text-muted origem">{{ $alvo === 'grupo' ? 'Título sem página' : $padrao }}</small>
  <button type="button" class="btn btn-sm btn-outline-danger tira">Tirar do menu</button>
</li>

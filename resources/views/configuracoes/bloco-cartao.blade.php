{{-- Uma página, própria ou automática, na aba "Blocos laterais". Recebe $cartao (alvo, titulo, lado, automatica). --}}
@php $chave = str_replace(':', '-', $cartao['alvo']); @endphp
<li class="cartao-bloco {{ $cartao['automatica'] ? 'automatica' : '' }}" data-grupo="{{ $cartao['automatica'] ? 'automatica' : 'propria' }}">
  <i class="fas fa-grip-vertical" aria-hidden="true"></i>
  <input type="hidden" name="blocos[{{ $chave }}][alvo]" value="{{ $cartao['alvo'] }}">
  <span class="titulo">{{ $cartao['titulo'] }}@if ($cartao['automatica']) <small class="text-muted">(automática)</small>@endif</span>
  <select class="form-control form-control-sm" name="blocos[{{ $chave }}][lado]" aria-label="Onde fica {{ $cartao['titulo'] }}">
    <option value="">Fora</option>
    <option value="esquerda" @selected($cartao['lado'] === 'esquerda')>Esquerda</option>
    <option value="direita" @selected($cartao['lado'] === 'direita')>Direita</option>
  </select>
</li>

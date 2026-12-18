{{-- Explicação no alto de cada aba das configurações. Recebe $texto (para que serve a aba) e $dicas (lista curta; aceita HTML do próprio sistema). --}}
<div class="ajuda-aba">
  <i class="fas fa-info-circle" aria-hidden="true"></i>
  <div>
    <p class="mb-1">{{ $texto }}</p>
    @if ($dicas ?? [])
      <ul class="mb-0">
        @foreach ($dicas as $dica)
          <li>{!! $dica !!}</li>
        @endforeach
      </ul>
    @endif
  </div>
</div>

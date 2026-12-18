{{-- Foto da pessoa em um círculo ou, se não houver, as iniciais. Recebe $nome e $foto (Imagem ou null). --}}
@if ($foto)
  <img class="iniciais" src="{{ route('imagens.show', $foto, false) }}" alt="" loading="lazy">
@else
  @php
    $partes = preg_split('/\s+/u', trim($nome));
    $iniciais = mb_substr($partes[0], 0, 1).(count($partes) > 1 ? mb_substr(end($partes), 0, 1) : '');
  @endphp
  <span class="iniciais" aria-hidden="true">{{ mb_strtoupper($iniciais) }}</span>
@endif

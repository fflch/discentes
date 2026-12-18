{{-- Nome, foto e endereço de um site nas tabelas do admin. Recebe $site. --}}
@php $slug = $site->enderecoPublico()?->slug; @endphp
<div class="pessoa">
  @include('partials.bolinha', ['nome' => $site->nome, 'foto' => $site->foto])
  <div>
    @if ($slug)
      <a href="{{ route('site', $slug) }}"><strong>{{ $site->nome }}</strong></a><br><small class="text-muted">/{{ $slug }}</small>
    @else
      <strong>{{ $site->nome }}</strong><br><small class="text-muted">{{ $site->suspenso() ? 'Fora do ar (moderação)' : ($site->sem_pagina ? 'Página desativada pelo aluno' : 'Sem endereço') }}</small>
    @endif
  </div>
</div>

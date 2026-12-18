{{-- Formulário do link alternativo. No passo a passo recebe $passo: para onde ir depois de salvar. --}}
@if ($site->endereco)
  <p>Endereço atual: <a class="text-break" href="{{ route('site', $site->endereco->slug) }}">{{ route('site', $site->endereco->slug) }}</a>
    @if ($alternativo && $site->padrao)
      <br><small class="text-muted">/{{ $site->padrao->slug }}, do seu e-mail, também continua funcionando.</small>
    @endif
  </p>
@else
  <p class="alert alert-warning">Seu site ainda não tem endereço. Escolha um abaixo para que ele possa ser acessado.</p>
@endif
<form method="post" action="{{ route('configuracoes.endereco') }}">
  @csrf @method('put')
  @isset ($passo) <input type="hidden" name="passo" value="{{ $passo }}"> @endisset
  <label for="slug">Link alternativo</label>
  <div class="form-inline">
    <span class="mr-2 text-break">{{ url('/') }}/</span>
    <input type="text" class="form-control mr-2 my-1" id="slug" name="slug" value="{{ old('slug', $alternativo?->slug) }}" maxlength="60">
    <button class="btn btn-primary">{{ isset($passo) ? 'Salvar e continuar' : 'Salvar link' }}</button>
  </div>
  <small class="text-muted">Leva ao mesmo site e é o usado na lista de alunos. Ao trocar ou deixar em branco, o link anterior deixa de funcionar.</small>
</form>

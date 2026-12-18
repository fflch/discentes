{{-- Cópia da tela da senhaunica-socialite. Mudança: a mensagem de quem não pode entrar explica a regra do portal. --}}
@extends(config('senhaunica.template'))

@section('content')

  @php($reason = $reason ?? null)
  @php($unidade = config('discentes.unidade'))

  @if ($reason == 'authServerDown')
    <div class="alert alert-warning mt-4">
      <div class="alert-heading h4">
        Serviço de autenticação indisponível
      </div>
      O serviço de autenticação da Universidade de São Paulo (Senha Única) está indisponível neste momento.
      Tente novamente mais tarde.<br>
      <a href="{{ route('login') }}" class="btn btn-outline-primary btn-sm mt-3">Tentar novamente</a>
    </div>
  @elseif ($reason == 'noLocalUser')
    <div class="acesso-negado mx-auto my-5" style="max-width: 40rem">
      <div class="alert alert-warning p-4">
        <h1 class="alert-heading h4">Você não pode entrar neste portal</h1>
        <p>O portal é só para <strong>alunos de pós-graduação</strong> e <strong>alunos de iniciação científica</strong>
          da {{ $unidade }}, com vínculo ativo.</p>
        <p class="mb-0">Não encontramos um desses vínculos para o seu número USP. Se você acabou de ingressar, o cadastro é
          atualizado todas as madrugadas: tente de novo amanhã. Se o seu vínculo terminou, o seu site continua no ar,
          mas não pode mais ser alterado.</p>
        <p class="mb-0 mt-2">Se o seu acesso foi bloqueado pela administração, você recebeu um e-mail com o motivo.</p>
      </div>
      <a href="{{ route('home') }}" class="btn btn-primary">Voltar ao início</a>
    </div>
  @else
    <div class="h4">Senhaunica-socialite</div>
    <div class="alert alert-danger mt-4">
      <div class="alert-heading h4">
        Serviço indisponível!
      </div>
      Inclua no seu arquivo App\Models\User o trait da senhaunica:
      <div class="ml-3">use \Uspdev\SenhaunicaSocialite\Traits\HasSenhaunica;</div>
    </div>
  @endif

@endsection

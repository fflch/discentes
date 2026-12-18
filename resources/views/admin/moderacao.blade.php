@extends('layout')

@section('title', 'Sites desativados e alunos bloqueados')

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
<div class="admin">
  <h1>Sites desativados e alunos bloqueados</h1>
  <p class="explica">Quando um site descumpre as regras do portal (por exemplo, conteúdo sem relação com a universidade ou com a pesquisa
    acadêmica), ele pode ser desativado, ou o aluno bloqueado. Nada é apagado: o conteúdo só deixa de aparecer, inclusive as imagens e os
    arquivos. O aluno recebe um e-mail com o motivo a cada mudança. Para desativar ou bloquear, use os botões em
    <a href="{{ route('admin.sites') }}">Sites criados</a> ou em <a href="{{ route('admin.alunos') }}">Alunos que podem criar sites</a>.</p>

  <h2 class="h4 mt-4">Alunos bloqueados <span class="text-muted">{{ $alunos->count() }}</span></h2>
  <p class="text-muted small">Não entram no portal, mesmo com vínculo, e o site está fora do ar.</p>
  @if ($alunos->isEmpty())
    <p>Nenhum aluno bloqueado.</p>
  @else
    <table class="table">
      <thead><tr><th>Aluno</th><th>Número USP</th><th>Bloqueado em</th><th>Motivo</th><th></th></tr></thead>
      <tbody>
        @foreach ($alunos as $aluno)
          <tr>
            <td><strong>{{ $aluno->nome }}</strong><small class="d-block text-muted">{{ $aluno->email }}</small></td>
            <td class="numero" data-nome="Número USP">{{ $aluno->codpes }}</td>
            <td class="numero" data-nome="Bloqueado em">{{ $aluno->bloqueado_em->format('d/m/Y H:i') }}</td>
            <td data-nome="Motivo">{!! nl2br(e($aluno->bloqueado_motivo)) !!}</td>
            <td>
              <form method="post" action="{{ route('admin.alunos.desbloquear', $aluno) }}" onsubmit="return confirm('Desbloquear {{ e($aluno->nome) }}? O aluno será avisado por e-mail.')">
                @csrf <button class="btn btn-sm btn-outline-success text-nowrap">Desbloquear</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif

  <h2 class="h4 mt-5">Sites desativados <span class="text-muted">{{ $sites->count() }}</span></h2>
  <p class="text-muted small">Fora do ar. O aluno ainda entra e pode corrigir o conteúdo; só o admin reativa.</p>
  @if ($sites->isEmpty())
    <p>Nenhum site desativado.</p>
  @else
    <table class="table">
      <thead><tr><th>Site</th><th>Número USP</th><th>Desativado em</th><th>Motivo</th><th></th></tr></thead>
      <tbody>
        @foreach ($sites as $site)
          <tr>
            <td>
              <strong>{{ $site->nome }}</strong>
              @if ($site->endereco) <small class="d-block text-muted">/{{ $site->endereco->slug }}</small> @endif
            </td>
            <td class="numero" data-nome="Número USP">{{ $site->codpes }}</td>
            <td class="numero" data-nome="Desativado em">{{ $site->desativado_em->format('d/m/Y H:i') }}</td>
            <td data-nome="Motivo">{!! nl2br(e($site->desativado_motivo)) !!}</td>
            <td>
              <form method="post" action="{{ route('admin.sites.reativar', $site) }}" onsubmit="return confirm('Reativar o site de {{ e($site->nome) }}? O aluno será avisado por e-mail.')">
                @csrf <button class="btn btn-sm btn-outline-success text-nowrap">Reativar</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection

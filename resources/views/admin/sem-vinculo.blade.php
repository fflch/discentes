@extends('layout')

@section('title', 'Sites de quem perdeu o vínculo')

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
<div class="admin">
  <h1>Sites de quem perdeu o vínculo</h1>
  <p class="explica">Alunos que criaram site e deixaram de ter vínculo de pós-graduação ou de iniciação científica (concluíram, desligaram-se ou o projeto
    terminou). Eles não entram mais no sistema, mas o site continua no ar. Se voltarem com um vínculo novo (um mestre que entra no doutorado, por
    exemplo), o acesso volta sozinho, com o mesmo site: o controle é pelo número USP.</p>

  @if ($sites->isEmpty())
    <p class="alert alert-info">Nenhum aluno com site perdeu o vínculo até agora.</p>
  @else
    <div class="ferramentas">
      <input type="search" class="form-control" id="busca-admin" placeholder="Buscar por nome ou número USP" aria-label="Buscar">
      <span class="text-muted"><span id="contador-admin">{{ $sites->count() }}</span> sites</span>
    </div>
    <table class="table admin-lista">
      <thead><tr><th>Aluno</th><th>Número USP</th><th>E-mail</th><th>Último vínculo</th><th>Início do vínculo</th><th>Perdeu o vínculo em</th><th>Disco</th></tr></thead>
      <tbody>
        @foreach ($sites as $site)
          <tr>
            <td>@include('admin.linha-site')</td>
            <td class="numero" data-nome="Número USP">{{ $site->codpes }}</td>
            <td data-nome="E-mail">{{ $site->aluno->email }}</td>
            <td data-nome="Último vínculo">
              <span class="categoria categoria-{{ $site->aluno->categoria }}">{{ $site->aluno->categoriaNome() }}</span>
              <small class="d-block text-muted">{{ $site->aluno->vinculo() }}</small>
            </td>
            <td class="numero" data-nome="Início do vínculo">{{ $site->aluno->inicio_vinculo?->format('d/m/Y') }}</td>
            <td class="numero text-danger font-weight-bold" data-nome="Perdeu o vínculo em">{{ $site->aluno->vinculo_perdido_em->format('d/m/Y') }}</td>
            <td class="numero" data-nome="Disco">{{ App\Support\Cota::formatar($site->usado) }}</td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection

@section('javascripts_bottom')
@parent
@include('admin.busca')
@endsection

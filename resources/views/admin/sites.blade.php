@extends('layout')

@section('title', 'Sites criados')

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
@php $logarComo = Route::has('SenhaunicaLoginAs'); @endphp
<div class="admin">
  <h1>Sites criados</h1>
  <p class="explica">Todos os alunos que já entraram e têm site, com ou sem vínculo. Quem mexeu por último vem primeiro.
    Na home só aparecem os que estão no ar e têm uma página ou o Lattes.</p>

  <div class="resumo">
    <div><strong>{{ $sites->count() }}</strong><span>sites</span></div>
    <div><strong>{{ $sites->filter(fn ($s) => ! $s->sem_pagina)->count() }}</strong><span>no ar</span></div>
    <div><strong>{{ $sites->filter(fn ($s) => $s->paginas->isNotEmpty())->count() }}</strong><span>com páginas criadas</span></div>
    <div><strong>{{ $sites->filter(fn ($s) => $s->aluno->vinculo_perdido_em)->count() }}</strong><span>de quem perdeu o vínculo</span></div>
  </div>

  @if ($sites->isEmpty())
    <p class="alert alert-info">Nenhum aluno criou site ainda.</p>
  @else
    @if ($logarComo)
      <form id="logar-como" method="post" action="{{ route('SenhaunicaLoginAs') }}">@csrf</form>
    @endif
    <div class="ferramentas">
      <input type="search" class="form-control" id="busca-admin" placeholder="Buscar por nome, número USP ou página" aria-label="Buscar">
      <span class="text-muted"><span id="contador-admin">{{ $sites->count() }}</span> sites</span>
    </div>
    <table class="table admin-lista">
      <thead><tr><th>Aluno</th><th>Número USP</th><th>Categoria</th><th>Páginas</th><th>Disco</th><th>Última alteração</th><th></th></tr></thead>
      <tbody>
        @foreach ($sites as $site)
          <tr>
            <td>@include('admin.linha-site')</td>
            <td class="numero" data-nome="Número USP">{{ $site->codpes }}</td>
            <td data-nome="Categoria">
              <span class="categoria categoria-{{ $site->aluno->categoria }}">{{ $site->aluno->categoriaNome() }}</span>
              @if ($site->aluno->vinculo_perdido_em)
                <small class="d-block text-danger">Sem vínculo desde {{ $site->aluno->vinculo_perdido_em->format('d/m/Y') }}</small>
              @endif
              @if ($site->aluno->bloqueado_em)
                <small class="d-block text-danger font-weight-bold">Aluno bloqueado</small>
              @endif
              @if ($site->desativado_em)
                <small class="d-block text-danger font-weight-bold">Site desativado pelo admin</small>
              @endif
            </td>
            <td data-nome="Páginas">
              <ul class="paginas">
                @forelse ($site->paginas as $pagina)
                  <li>{{ $pagina->titulo }}</li>
                @empty
                  <li class="text-muted small">Nenhuma página própria</li>
                @endforelse
              </ul>
            </td>
            <td class="numero" data-nome="Disco">{{ App\Support\Cota::formatar($site->usado) }}</td>
            <td class="numero" data-nome="Última alteração">{{ \Illuminate\Support\Carbon::parse($site->alterado_em)->format('d/m/Y H:i') }}</td>
            <td>
              <div class="d-flex flex-column" style="gap: .3rem">
                @if ($logarComo && ! $site->aluno->vinculo_perdido_em && ! $site->aluno->bloqueado_em)
                  <button class="btn btn-sm btn-outline-primary text-nowrap" form="logar-como" name="codpes" value="{{ $site->codpes }}" aria-label="Logar como {{ $site->nome }}">Logar como</button>
                @endif
                @if ($site->desativado_em)
                  <form method="post" action="{{ route('admin.sites.reativar', $site) }}">@csrf <button class="btn btn-sm btn-outline-success text-nowrap w-100">Reativar site</button></form>
                @else
                  <a class="btn btn-sm btn-outline-danger text-nowrap" href="{{ route('admin.sites.desativar', $site) }}">Desativar site</a>
                @endif
                @if ($site->aluno->bloqueado_em)
                  <form method="post" action="{{ route('admin.alunos.desbloquear', $site->aluno) }}">@csrf <button class="btn btn-sm btn-outline-success text-nowrap w-100">Desbloquear aluno</button></form>
                @else
                  <a class="btn btn-sm btn-outline-danger text-nowrap" href="{{ route('admin.alunos.bloquear', $site->aluno) }}">Bloquear aluno</a>
                @endif
              </div>
            </td>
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

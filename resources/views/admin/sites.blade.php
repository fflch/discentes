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
    <div><strong>{{ $todos->count() }}</strong><span>sites</span></div>
    <div><strong>{{ $todos->filter(fn ($s) => ! $s->sem_pagina)->count() }}</strong><span>no ar</span></div>
    <div><strong>{{ $todos->filter(fn ($s) => $s->todasAsPaginas->isNotEmpty())->count() }}</strong><span>com páginas criadas</span></div>
    <div><strong>{{ $todos->filter(fn ($s) => $s->aluno->vinculo_perdido_em)->count() }}</strong><span>de quem perdeu o vínculo</span></div>
  </div>

  <div class="ferramentas">
    <div class="btn-group filtro" role="group" aria-label="Vínculo do dono">
      @foreach ([null => 'Todos', 'com' => 'Com vínculo', 'sem' => 'Sem vínculo'] as $chave => $nome)
        <a class="btn btn-sm {{ $vinculo === ($chave ?: null) ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('admin.sites', array_filter(['vinculo' => $chave])) }}">{{ $nome }}</a>
      @endforeach
    </div>
    <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.idiomas') }}"><i class="fas fa-language"></i> Páginas em outros idiomas</a>
  </div>
  @if ($vinculo === 'sem')
    <p class="explica">Alunos que criaram site e deixaram de ter vínculo de pós-graduação ou de iniciação científica (concluíram, desligaram-se ou
      o projeto terminou), de quem perdeu o vínculo há menos tempo para o mais antigo. Eles não entram mais, mas o site continua no ar. Se
      voltarem com um vínculo novo (um mestre que entra no doutorado, por exemplo), o acesso volta sozinho, com o mesmo site: o controle é
      pelo número USP.</p>
  @endif

  @if ($sites->isEmpty())
    <p class="alert alert-info">{{ match ($vinculo) { 'sem' => 'Nenhum aluno com site perdeu o vínculo até agora.', 'com' => 'Nenhum site de aluno com vínculo.', default => 'Nenhum aluno criou site ainda.' } }}</p>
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
              @include('admin.situacao-vinculo', ['aluno' => $site->aluno])
              @if ($site->aluno->bloqueado_em)
                <small class="d-block text-danger font-weight-bold">Aluno bloqueado</small>
              @endif
              @if ($site->desativado_em)
                <small class="d-block text-danger font-weight-bold">Site desativado pelo admin</small>
              @endif
            </td>
            <td data-nome="Páginas">
              <ul class="paginas">
                @forelse ($site->todasAsPaginas as $pagina)
                  <li>@if ($pagina->idioma !== 'pt')@include('partials.bandeira', ['codigo' => $pagina->idioma]) <span class="sr-only">({{ App\Support\Idiomas::TODOS[$pagina->idioma]['pt'] ?? $pagina->idioma }})</span>@endif {{ $pagina->titulo }}</li>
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
                <a class="btn btn-sm btn-danger text-nowrap" href="{{ route('admin.sites.apagar', $site) }}"><i class="fas fa-trash-alt"></i> Apagar site</a>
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

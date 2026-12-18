@extends('layout')

@section('title', 'Uso de disco')

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
@php use App\Support\Cota; @endphp
<div class="admin">
  <h1>Uso de disco</h1>
  <p class="explica">Imagens (inclusive as fotos) e arquivos enviados por todos os alunos. Cada site pode usar até
    <strong>{{ Cota::formatar($limite) }}</strong> (<code>DISCENTES_COTA_MB</code> no <code>.env</code>).</p>

  <div class="resumo">
    <div><strong>{{ Cota::formatar($total) }}</strong><span>no total</span></div>
    <div><strong>{{ number_format($arquivos, 0, ',', '.') }}</strong><span>imagens e arquivos</span></div>
    <div><strong>{{ $sites->where('usado', '>', 0)->count() }}</strong><span>sites com arquivos</span></div>
    <div><strong>{{ $sites->filter(fn ($s) => $s->usado >= $limite * .9)->count() }}</strong><span>com 90% ou mais da cota</span></div>
  </div>

  @if ($sites->where('usado', '>', 0)->isEmpty())
    <p class="alert alert-info">Nenhum arquivo enviado ainda.</p>
  @else
    <div class="ferramentas">
      <input type="search" class="form-control" id="busca-admin" placeholder="Buscar por nome ou número USP" aria-label="Buscar">
    </div>
    <table class="table admin-lista">
      <thead><tr><th>Aluno</th><th>Número USP</th><th>Imagens</th><th>Arquivos</th><th>Total</th><th>Da cota</th></tr></thead>
      <tbody>
        @foreach ($sites->where('usado', '>', 0) as $site)
          @php $parte = min(100, round($site->usado / $limite * 100)); @endphp
          <tr>
            <td>
              <strong>{{ $site->nome }}</strong>
              @if ($site->aluno?->vinculo_perdido_em) <small class="d-block text-danger">Sem vínculo</small> @endif
            </td>
            <td class="numero" data-nome="Número USP">{{ $site->codpes }}</td>
            <td class="numero" data-nome="Imagens">{{ $site->imagens_count }} · {{ Cota::formatar((int) $site->imagens_sum_tamanho) }}</td>
            <td class="numero" data-nome="Arquivos">{{ $site->arquivos_count }} · {{ Cota::formatar((int) $site->arquivos_sum_tamanho) }}</td>
            <td class="numero font-weight-bold" data-nome="Total">{{ Cota::formatar($site->usado) }}</td>
            <td data-nome="Da cota">
              <div class="d-flex align-items-center" style="gap: .5rem">
                <div class="barra {{ $parte >= 90 ? 'cheia' : '' }}" role="img" aria-label="{{ $parte }}% da cota"><span style="width: {{ $parte }}%"></span></div>
                <span class="numero small">{{ $parte }}%</span>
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

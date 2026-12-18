@extends('layout')

@section('title', 'Versão de '.$versao->created_at->format('d/m/Y H:i'))

@section('styles')
@parent
@include('site.estilos')
@endsection

@section('content')
<div class="alert alert-info">
  Versão gravada em {{ $versao->created_at->format('d/m/Y H:i:s') }}.
  <a href="{{ route('versoes.index', $pagina) }}">Voltar para as versões</a>
</div>
<h1 class="h3">{{ $versao->titulo }}</h1>
<div class="conteudo-site">{!! $versao->conteudo !!}</div>
@endsection

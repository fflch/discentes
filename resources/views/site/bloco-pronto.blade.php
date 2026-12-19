{{-- Resumo de uma página automática num bloco lateral, com link para a página inteira. Recebe $bloco (tipo, titulo, url) e $aluno. --}}
@php
  $lattes = $aluno?->lattes;
  $extensao = $aluno?->extensao;
  $quantos = fn ($n, $um, $varios) => $n ? ['texto' => $n.' '.($n === 1 ? $um : $varios)] : null;
  $itens = match ($bloco['tipo']) {
      'lattes' => array_values(array_filter([
          $lattes?->atualizado_em ? ['texto' => 'Atualizado em '.$lattes->atualizado_em->format('d/m/Y')] : null,
          $lattes?->orcid ? ['texto' => 'ORCID '.$lattes->orcid] : null,
      ])),
      'extensao' => array_values(array_filter([
          $quantos(count($extensao?->ministrando ?? []), 'curso que ministra agora', 'cursos que ministra agora'),
          $quantos(count($extensao?->ministrados ?? []), 'curso ministrado', 'cursos ministrados'),
          $quantos(count($extensao?->concluidos ?? []), 'curso concluído', 'cursos concluídos'),
      ])),
      default => [],
  };
@endphp
<section class="bloco bloco-pronto">
  <h2>{{ $bloco['titulo'] }}</h2>
  @if ($itens)
    <ul>
      @foreach (array_slice($itens, 0, 6) as $i)
        <li>{{ $i['texto'] }}</li>
      @endforeach
    </ul>
  @endif
  @if ($bloco['url'])
    <a class="ver-tudo" href="{{ $bloco['url'] }}">{{ $bloco['tipo'] === 'lattes' ? 'Ver o currículo' : 'Ver tudo' }}</a>
  @endif
</section>

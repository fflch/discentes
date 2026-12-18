{{-- Pesquisa, publicações, eventos, orientações... Cada lista abre e fecha; a primeira de cada grupo já vem aberta. --}}
@php
  $linhas = $lattes->perfil['linhas'] ?? [];
  $projetos = $lattes->perfil['projetos'] ?? [];
  $grupos = $lattes->producao ?? [];
@endphp

@if ($linhas || $projetos)
  <section id="pesquisa">
    <h2>Pesquisa</h2>
    @foreach (['Linhas de pesquisa' => $linhas, 'Projetos' => $projetos] as $titulo => $itens)
      @continue(! $itens)
      <details @if ($loop->first || ! $linhas) open @endif>
        <summary>{{ $titulo }} <span>{{ count($itens) }}</span></summary>
        <ol class="itens">
          @foreach ($itens as $i)
            <li>
              @isset ($i['inicio'])
                <span class="ano">{{ $i['inicio'] }}</span>
              @endisset
              <div>
                <span class="titulo">{{ $i['titulo'] }}</span>
                @isset ($i['inicio'])
                  <span class="suave">{{ implode(' · ', array_filter([$i['natureza'] ?? null, $i['fim'] ? 'Até '.$i['fim'] : (($i['desativado'] ?? false) ? 'Desativado' : 'Em andamento'), implode(', ', $i['financiadores'])])) }}</span>
                @endisset
                @if ($i['descricao'])
                  <p class="descricao">{{ $i['descricao'] }}</p>
                @endif
              </div>
            </li>
          @endforeach
        </ol>
      </details>
    @endforeach
  </section>
@endif

@foreach ($grupos as $grupo => $tipos)
  <section id="{{ Str::slug($grupo) }}">
    <h2>{{ $grupo }}</h2>
    @foreach ($tipos as $titulo => $itens)
      <details id="{{ Str::slug($grupo.' '.$titulo) }}" @if ($loop->first) open @endif>
        <summary>{{ $titulo }} <span>{{ count($itens) }}</span></summary>
        <ol class="itens">
          @foreach ($itens as $i)
            <li>
              <span class="ano">{{ $i['ano'] }}</span>
              <div>
                @if ($i['link'])
                  <a class="titulo" href="{{ $i['link'] }}" target="_blank" rel="noopener nofollow">{{ $i['titulo'] }}</a>
                @else
                  <span class="titulo">{{ $i['titulo'] }}</span>
                @endif
                @if ($i['autores'])
                  <span class="suave">{{ $i['autores'] }}</span>
                @endif
                @if ($i['detalhe'])
                  <span class="suave">{{ $i['detalhe'] }}</span>
                @endif
              </div>
            </li>
          @endforeach
        </ol>
      </details>
    @endforeach
  </section>
@endforeach

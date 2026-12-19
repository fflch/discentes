{{-- Um grupo da produção (publicações, eventos, orientações...). Cada lista abre e fecha; a primeira já vem aberta, menos se o bloco
     vier fechado ($fechado): aí só os títulos das listas. Recebe $grupo, $tipos e $fechado. --}}
<section id="{{ Str::slug($grupo) }}">
  <h2>{{ $grupo }}</h2>
  @foreach ($tipos as $titulo => $itens)
    <details class="lista" id="{{ Str::slug($grupo.' '.$titulo) }}" @if ($loop->first && ! ($fechado ?? false)) open @endif>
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

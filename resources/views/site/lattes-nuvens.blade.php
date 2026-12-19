{{-- Nuvens de palavras-chave e de coautores. Recebe $nuvens (perfil['nuvens'] do Lattes, de App\Support\LattesNuvens) e $fechado. --}}
@php
  $links = App\Support\LattesNuvens::links($nuvens['coautores'] ?? []);
  // tamanho pela raiz da frequência, para os pequenos não sumirem perto do maior. A ordem mistura grandes e pequenos,
  // sempre a mesma para o mesmo texto: em ordem de tamanho, a nuvem vira uma pirâmide
  $nuvem = function (array $itens, int $limite) {
      $itens = array_slice($itens, 0, $limite);
      if (! $itens) {
          return [];
      }
      $max = max(array_column($itens, 'n'));
      $min = min(array_column($itens, 'n'));
      foreach ($itens as &$item) {
          $peso = $max === $min ? 1 : sqrt(($item['n'] - $min) / ($max - $min));
          $item += ['tamanho' => round(.85 + .95 * $peso, 2), 'nivel' => $peso > .6 ? 1 : ($peso > .25 ? 2 : 3)];
      }
      unset($item);
      usort($itens, fn ($a, $b) => crc32($a['texto'] ?? $a['nome']) <=> crc32($b['texto'] ?? $b['nome']));

      return $itens;
  };
  $palavras = $nuvem($nuvens['palavras'] ?? [], 25);
  $coautores = $nuvem($nuvens['coautores'] ?? [], 20);
  $trabalhos = fn ($n) => $n === 1 ? '1 trabalho' : $n.' trabalhos';
@endphp
<style>
  .lattes .nuvens { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 22rem), 1fr)); gap: 1.5rem; }
  .lattes .nuvens figure { margin: 0; padding: 1.25rem 1.5rem 1.5rem; border: 1px solid var(--linha); border-radius: 1rem; }
  .lattes .nuvens h3 { font-size: 1.05rem; font-weight: 600; margin: 0; }
  .lattes .nuvens figcaption p { margin: .15rem 0 1rem; font-size: .9rem; color: var(--suave); }
  .lattes .nuvem { display: flex; flex-wrap: wrap; align-items: center; justify-content: center; gap: .3rem .9rem; list-style: none; margin: 0; padding: 0; line-height: 1.2; text-align: center; }
  .lattes .nuvem li { font-size: calc(var(--t) * 1rem); }
  .lattes .nuvem .n1 { font-weight: 700; color: var(--cor); letter-spacing: -.01em; }
  .lattes .nuvem .n2 { font-weight: 600; color: var(--cor); opacity: .85; }
  .lattes .nuvem .n3 { color: var(--suave); }
  .lattes .nuvem a { color: inherit; }
  .lattes .nuvem a:hover, .lattes .nuvem a:focus { text-decoration: underline; text-decoration-color: var(--destaque); text-decoration-thickness: 2px; }
</style>
<x-bloco id="temas-e-coautorias" titulo="Temas e coautorias" :fechado="$fechado ?? false">
  <div class="nuvens">
    @if ($palavras)
      <figure>
        <figcaption>
          <h3>Palavras-chave</h3>
          <p>As mais usadas nos trabalhos e linhas de pesquisa. Quanto maior, mais vezes aparece.</p>
        </figcaption>
        <ul class="nuvem">
          @foreach ($palavras as $p)
            <li class="n{{ $p['nivel'] }}" style="--t: {{ $p['tamanho'] }}" title="{{ $trabalhos($p['n']) }}">{{ $p['texto'] }}<span class="sr-only"> ({{ $trabalhos($p['n']) }})</span></li>
          @endforeach
        </ul>
      </figure>
    @endif
    @if ($coautores)
      <figure>
        <figcaption>
          <h3>Coautores</h3>
          <p>Com quem mais escreveu e apresentou trabalhos. O nome leva ao site ou ao Lattes da pessoa, quando ele está no currículo.</p>
        </figcaption>
        <ul class="nuvem">
          @foreach ($coautores as $c)
            <li class="n{{ $c['nivel'] }}" style="--t: {{ $c['tamanho'] }}" title="{{ $trabalhos($c['n']) }} juntos">
              @if ($c['id'] && isset($links[$c['id']]))
                <a href="{{ $links[$c['id']] }}">{{ $c['nome'] }}</a>
              @else
                {{ $c['nome'] }}
              @endif
              <span class="sr-only"> ({{ $trabalhos($c['n']) }})</span>
            </li>
          @endforeach
        </ul>
      </figure>
    @endif
  </div>
</x-bloco>

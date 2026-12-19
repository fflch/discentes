@php
  // só os blocos que a pessoa quer mostrar, na ordem dela (PaginasProntas::SECOES); os fechados vêm só com o título
  $secoes = $secoes ?? App\Support\PaginasProntas::secoes('extensao', null);
  $fechadas ??= [];
  $listas = [];
  foreach ($secoes as $secao) {
      if ($cursos = $extensao?->{$secao} ?? []) {
          $listas[$secao] = $cursos;
      }
  }
@endphp
@extends('site.pronta', [
    'titulo' => 'Cursos de extensão',
    'atualizado' => $extensao?->updated_at,
    'vazia' => ! $listas,
    'mensagem' => 'Nenhum curso de extensão para mostrar.',
])

@section('lista')
@php
  $data = fn ($d) => Illuminate\Support\Carbon::parse($d)->format('d/m/Y');
  $titulos = [
      'ministrando' => 'Ministrando agora',
      'ministrados' => 'Cursos que ministrou',
      'concluidos' => 'Cursos que concluiu',
  ];
  // nome do curso com link para a página da atividade no Apolo, quando o código já foi copiado
  $nome = fn ($c) => ($url = App\Models\Extensao::linkApolo($c))
      ? new Illuminate\Support\HtmlString('<a href="'.e($url).'" target="_blank" rel="noopener">'.e($c['nome']).'</a>')
      : $c['nome'];
  $formato = fn ($c) => implode(', ', array_filter([$c['modalidade'], $c['a_distancia'] ? 'a distância' : 'presencial']));
@endphp
<p class="suave">Cursos de cultura e extensão da FFLCH: os que {{ $site->nome }} ministrou e os que fez e concluiu com aprovação.</p>
@foreach ($listas as $secao => $cursos)
  <x-bloco :titulo="$titulos[$secao]" :id="$secao" :fechado="in_array($secao, $fechadas, true)" :total="count($cursos)">
    @if ($secao === 'ministrando')
      <ul>
        @foreach ($cursos as $c)
          <li>
            <strong>{{ $nome($c) }}</strong>
            <span class="suave">
              {{ implode(' · ', array_filter([
                  $c['modalidade'],
                  $c['a_distancia'] ? 'A distância' : 'Presencial',
                  'de '.$data($c['inicio']).' a '.$data($c['fim']),
                  implode(' e ', $c['papeis'] ?? []),
              ])) }}
            </span>
          </li>
        @endforeach
      </ul>
    @else
      <div class="historico">
        <table>
          <thead>
            <tr>
              <th scope="col">Ano</th><th scope="col">Curso</th><th scope="col">Modalidade</th>
              @if ($secao === 'ministrados') <th scope="col">Participação</th> @endif
            </tr>
          </thead>
          <tbody>
            @foreach ($cursos as $c)
              <tr>
                <td class="numero" title="de {{ $data($c['inicio']) }} a {{ $data($c['fim']) }}">{{ substr($c['fim'], 0, 4) }}</td>
                <td>{{ $nome($c) }}</td>
                <td class="tipo">{{ $formato($c) }}</td>
                @if ($secao === 'ministrados') <td class="tipo">{{ implode(' e ', $c['papeis'] ?? []) }}</td> @endif
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </x-bloco>
@endforeach
@endsection

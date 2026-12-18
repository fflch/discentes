{{-- Se o dono ainda tem vínculo de pós ou IC, ou quando o perdeu. Recebe $aluno. --}}
@if ($aluno->vinculo_perdido_em)
  <small class="d-block text-danger"><i class="fas fa-times-circle"></i> Perdeu o vínculo em {{ $aluno->vinculo_perdido_em->format('d/m/Y') }}</small>
  <small class="d-block text-muted">Último: {{ $aluno->vinculo() }}@if ($aluno->inicio_vinculo), desde {{ $aluno->inicio_vinculo->format('d/m/Y') }}@endif</small>
@else
  <small class="d-block text-success"><i class="fas fa-check-circle"></i> Com vínculo: {{ $aluno->vinculo() }}@if ($aluno->inicio_vinculo), desde {{ $aluno->inicio_vinculo->format('d/m/Y') }}@endif</small>
@endif

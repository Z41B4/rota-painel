@extends('layout')
@section('title','Indicadores')
@section('content')
@php
    $taxa = fn($t) => $t['entregues'] ? round(100 * $t['pontuais'] / $t['entregues']).'%' : '—';
@endphp
<div class="heading"><div><h1>Indicadores</h1><p>Pontualidade das entregas concluídas em todo o período.</p></div></div>
<div class="kpis">
@foreach([['Pontualidade',$taxa($dados),'done','verde'],['Dentro do prazo',$dados['pontuais'],'clock','azul'],['Fora do prazo',$dados['entregues']-$dados['pontuais'],'alert','laranja'],['Em aberto',$dados['pendentes'],'box','roxo']] as [$nome,$valor,$icone,$cor])
<div class="kpi {{ $cor }}"><span class="icone"><x-icon :name="$icone" size="23"/></span><div>{{ $nome }}<strong>{{ $valor }}</strong></div></div>
@endforeach
</div>
<section class="analise">
<h2>Desempenho por trecho</h2>
<div class="tabela">
<table>
<thead><tr><th>Trajeto</th><th>Envios</th><th>Concluídos</th><th>No prazo</th><th>Pontualidade</th></tr></thead>
<tbody>
@forelse($dados['trechos'] as $trecho)
<tr><td><b>{{ $trecho['origem'] }} → {{ $trecho['destino'] }}</b></td>
<td>{{ $trecho['total'] }}</td><td>{{ $trecho['entregues'] }}</td><td>{{ $trecho['pontuais'] }}</td>
<td><div class="porcentagem">
@if($trecho['entregues'])<progress max="{{ $trecho['entregues'] }}" value="{{ $trecho['pontuais'] }}"></progress>@endif
{{ $taxa($trecho) }}</div></td></tr>
@empty
<tr><td colspan="5">Cadastre uma entrega para acompanhar os indicadores.</td></tr>
@endforelse
</tbody></table>
</div>
</section>
@endsection

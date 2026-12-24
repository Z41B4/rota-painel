@extends('layout')
@section('title','Entregas')
@section('content')
@php
    $estados = ['em_rota'=>'Em rota','aguardando'=>'Aguardando','entregue'=>'Entregue'];
    $etapas = ['aguardando'=>'Entrega criada','em_rota'=>'Saiu para entrega','entregue'=>'Entrega concluída'];
    $cards = [
        'todas'=>['Total de entregas','box','azul'],
        'em_rota'=>['Em rota','truck','roxo'],
        'atrasadas'=>['Em atraso','alert','laranja'],
        'entregues'=>['Entregues','done','verde']
    ];
    $filtro = $filtros['filtro'] ?? 'todas';
    $data = fn ($valor) => \Illuminate\Support\Carbon::parse($valor)->timezone(config('rota.fuso'))->locale('pt_BR')->translatedFormat('d M · H:i');
@endphp
<div class="heading">
<div><h1>Entregas</h1><p>Acompanhe os envios e atualize cada etapa.</p></div>
<button class="primary" data-abrir="nova"><x-icon name="plus" size="18"/>Nova entrega</button>
</div>
<div class="kpis">
@foreach($cards as $key => [$nome,$icone,$cor])
<a href="{{ route('inicio',['filtro'=>$key]) }}" class="kpi {{ $cor }}" @if($filtro===$key) aria-current="true" @endif>
<span class="icone"><x-icon :name="$icone" size="23"/></span>
<div>{{ $nome }}<strong>{{ $lista['totais'][$key] }}</strong></div>
</a>
@endforeach
</div>
<div class="colunas">
<section class="lista">
<form method="get" action="{{ route('inicio') }}" class="busca">
<label><x-icon name="search" size="18"/><input type="search" aria-label="Buscar entrega" placeholder="Código, cliente ou cidade" name="busca" maxlength="70" value="{{ $filtros['busca'] ?? '' }}"></label>
<select name="filtro" aria-label="Filtrar por situação" data-enviar>
@foreach(['todas'=>'Todas as situações','aguardando'=>'Aguardando','em_rota'=>'Em rota','atrasadas'=>'Em atraso','entregues'=>'Entregues'] as $key=>$valor)
<option value="{{ $key }}" @selected($key===$filtro)>{{ $valor }}</option>
@endforeach
</select><button class="secondary">Buscar</button>
</form>
<div class="cab linha"><span>Entrega / Cliente</span><span>Trecho</span><span>Prazo</span><span>Situação</span></div>
@forelse($lista['itens'] as $item)
<a class="linha registro" href="{{ route('inicio', $filtros+['codigo'=>$item['codigo']]) }}#detalhe" @if($item['codigo']===$foco['codigo']) aria-current="true" @endif>
<span><b>{{ $item['codigo'] }}</b><small>{{ $item['cliente'] }}</small></span>
<span class="trajeto">{{ $item['origem'] }}<small>→ {{ $item['destino'] }}</small></span>
<span class="prazo {{ $item['atrasada']?'atrasada':'' }}">{{ $data($item['prazo']) }}@if($item['atrasada'])<small>Em atraso</small>@endif</span>
<span><em class="badge {{ $item['estado'] }}">{{ $estados[$item['estado']] }}</em></span>
<x-icon name="next" size="16"/>
</a>
@empty
<div class="vazio"><h2>Nenhuma entrega encontrada</h2><a href="{{ route('inicio') }}">Limpar filtros</a></div>
@endforelse
<footer><span>{{ $lista['encontrados'] }} {{ $lista['encontrados']===1 ? 'resultado' : 'resultados' }}</span>
@if($lista['paginas']>1)
<div class="paginas">
@foreach([-1=>'back',1=>'next'] as $passo=>$icone)
@php($numero=$lista['pagina']+$passo)
@if($passo===1)<span>{{ $lista['pagina'] }} de {{ $lista['paginas'] }}</span>@endif
@if($numero>=1 && $numero<=$lista['paginas'])
<a aria-label="{{ $passo===1?'Próxima página':'Página anterior' }}" href="{{ route('inicio',array_merge($filtros,['pagina'=>$numero])) }}"><x-icon :name="$icone" size="15"/></a>
@else
<span class="disabled"><x-icon :name="$icone" size="15"/></span>
@endif
@endforeach
</div>
@endif
</footer>
</section>
<aside id="detalhe">
@if($foco)
<div class="aside-title"><h2>{{ $foco['codigo'] }}</h2><em class="badge {{ $foco['estado'] }}">{{ $estados[$foco['estado']] }}</em></div>
<p class="cliente">{{ $foco['cliente'] }}</p>
<div class="mapa" aria-hidden="true"></div>
<div class="cidades"><b>{{ $foco['origem'] }}</b><x-icon name="arrow" size="16"/><b>{{ $foco['destino'] }}</b></div>
<p class="previsao {{ $foco['atrasada']?'atrasada':'' }}"><x-icon name="clock" size="16"/>Prazo {{ $data($foco['prazo']) }}</p>
<h3>Histórico</h3>
<ol>
@foreach($foco['eventos'] as $evento)
<li><div><b>{{ $etapas[$evento['estado']] }}</b><time>{{ $data($evento['instante']) }}</time></div>
@if($evento['nota'])<small>{{ $evento['nota'] }}</small>@endif</li>
@endforeach
</ol>
@if($foco['proximos'])
<button class="primary wide" data-abrir="evento">{{ $foco['proximos'][0]==='em_rota'?'Iniciar rota':'Confirmar entrega' }}<x-icon name="arrow" size="17"/></button>
<dialog id="evento">
<form method="post" action="{{ route('avancar',$foco['codigo']) }}">@csrf
<div class="aside-title"><h2>Atualizar {{ $foco['codigo'] }}</h2><button type="button" data-fechar aria-label="Fechar"><x-icon name="close"/></button></div>
<p>{{ $foco['cliente'] }} · {{ $foco['destino'] }}</p>
<input type="hidden" name="versao" value="{{ $foco['versao'] }}">
<input type="hidden" name="estado" value="{{ $foco['proximos'][0] }}">
<label>Observação opcional<textarea name="nota" maxlength="180" rows="3" placeholder="Detalhes da operação"></textarea></label>
<button class="primary wide">Registrar como {{ strtolower($estados[$foco['proximos'][0]]) }}</button>
</form>
</dialog>
@else
<p class="flash"><x-icon name="done" size="17"/>Entrega concluída</p>
@endif
@else
<div class="vazio">Os detalhes da entrega aparecerão aqui.</div>
@endif
</aside>
</div>
<dialog id="nova" @if($errors->cadastro->any()) data-reabrir @endif>
<form method="post" action="{{ route('criar') }}">@csrf
<div class="aside-title"><h2>Nova entrega</h2><button type="button" data-fechar aria-label="Fechar"><x-icon name="close"/></button></div>
@if($errors->cadastro->any())<p role="alert" class="flash erro">{{ $errors->cadastro->first() }}</p>@endif
@foreach(['cliente'=>'Cliente','origem'=>'Cidade de origem','destino'=>'Cidade de destino'] as $campo=>$rotulo)
<label>{{ $rotulo }}<input name="{{ $campo }}" required minlength="2" maxlength="70" value="{{ old($campo) }}"></label>
@endforeach
<label>Prazo (horário de Brasília)<input type="datetime-local" name="prazo" required value="{{ old('prazo') }}"></label>
<button class="primary wide">Criar entrega</button>
</form>
</dialog>
@endsection

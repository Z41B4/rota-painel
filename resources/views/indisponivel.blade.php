@extends('layout')
@section('title','Falha de conexão')
@section('content')
<section class="vazio falha">
<h1>{{ $credencial ? 'Acesso à API recusado' : 'API indisponível' }}</h1>
<p>{{ $credencial ? 'Confira se o token está igual nos dois serviços.' : 'Verifique se a API está em execução e consulte o histórico antes de repetir uma ação.' }}</p>
<a class="primary" href="{{ route('inicio') }}">Voltar às entregas</a>
</section>
@endsection

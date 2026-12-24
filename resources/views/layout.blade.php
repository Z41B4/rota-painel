<!doctype html>
<html lang="pt-BR">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title') · Rota</title>
<link rel="stylesheet" href="/rota.css">
<script src="/rota.js" defer></script>
</head>
<body>
<header><div class="wrap top">
<a class="marca" href="{{ route('inicio') }}">
<svg width="34" height="34" viewBox="0 0 36 36" aria-hidden="true"><path fill="#50e0c1" d="M1 13 35 2 23 35l-7-15z"/><path fill="#10253e" d="m10 17 18-9-12 13z"/></svg>Rota</a>
<nav><a href="{{ route('inicio') }}" @if(request()->routeIs('inicio')) aria-current="page" @endif><x-icon name="truck"/>Entregas</a>
<a href="{{ route('indicadores') }}" @if(request()->routeIs('indicadores')) aria-current="page" @endif><x-icon name="chart"/>Indicadores</a></nav>
<div class="conexao {{ isset($credencial) ? 'off' : '' }}">{{ isset($credencial) ? 'Sem conexão' : 'API conectada' }}</div>
<a class="refresh" href="{{ request()->isMethod('get') ? request()->fullUrl() : route('inicio') }}" aria-label="Atualizar dados" title="Atualizar dados"><x-icon name="refresh" size="17"/></a>
</div></header>
<main class="wrap">
@if(session('aviso'))<p role="status" class="flash">{{ session('aviso') }}</p>@endif
@if(session('erro') || $errors->any())<p role="alert" class="flash erro">{{ session('erro') ?? $errors->first() }}</p>@endif
@yield('content')
</main>
</body></html>

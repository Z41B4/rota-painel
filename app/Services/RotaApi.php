<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

final class RotaApi
{
    private function cliente(): PendingRequest
    {
        return Http::baseUrl(rtrim(config('rota.url'), '/').'/v1')
            ->acceptJson()
            ->withToken((string) config('rota.token'))
            ->withoutRedirecting()
            ->connectTimeout(2)
            ->timeout(5);
    }

    public function entregas(array $filtros): array
    {
        return $this->cliente()->get('entregas', $filtros)->throw()->json();
    }

    public function detalhes(string $codigo): array
    {
        return $this->cliente()->get("entregas/{$codigo}")->throw()->json();
    }

    public function indicadores(): array
    {
        return $this->cliente()->get('indicadores')->throw()->json();
    }

    public function criar(array $dados): array
    {
        return $this->cliente()->post('entregas', $dados)->throw()->json();
    }

    public function avancar(string $codigo, array $dados): array
    {
        return $this->cliente()->post("entregas/{$codigo}/eventos", $dados)->throw()->json();
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\RotaApi;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class OperacaoController extends Controller
{
    public function __construct(private RotaApi $api) {}

    public function index(Request $request)
    {
        $validator = Validator::make($request->query(), [
            'busca' => ['nullable', 'string', 'max:70'],
            'filtro' => ['in:todas,aguardando,em_rota,atrasadas,entregues'],
            'pagina' => ['integer', 'between:1,100000'],
            'codigo' => ['regex:/^RT-[0-9]+$/D'],
        ]);
        if ($validator->fails()) {
            return to_route('inicio')->with('erro', 'Revise os filtros da consulta.');
        }
        $filtros = $validator->validated();
        $escolha = $filtros['codigo'] ?? null;
        unset($filtros['codigo']);
        try {
            $lista = $this->api->entregas($filtros);
            $codigos = array_column($lista['itens'], 'codigo');
            $codigo = in_array($escolha, $codigos, true) ? $escolha : ($codigos[0] ?? null);
            $foco = $codigo ? $this->api->detalhes($codigo) : null;
            return view('entregas', compact('lista', 'foco', 'filtros'));
        } catch (ConnectionException|RequestException $e) {
            return $this->indisponivel($e);
        }
    }

    public function indicadores()
    {
        try {
            return view('indicadores', ['dados' => $this->api->indicadores()]);
        } catch (ConnectionException|RequestException $e) {
            return $this->indisponivel($e);
        }
    }

    public function criar(Request $request)
    {
        $dados = $request->validateWithBag('cadastro', [
            'cliente' => ['required','string','min:2','max:70'],
            'origem' => ['required','string','min:2','max:70'],
            'destino' => ['required','string','min:2','max:70','different:origem'],
            'prazo' => ['required','date_format:Y-m-d\TH:i'],
        ], [
            'required' => 'Preencha todos os campos.',
            'min' => 'Use pelo menos dois caracteres em cada nome.',
            'max' => 'Use até 70 caracteres por campo.',
            'different' => 'Origem e destino precisam ser diferentes.',
            'date_format' => 'Informe data e hora de entrega.',
        ]);
        $dados['prazo'] = Carbon::parse($dados['prazo'], config('rota.fuso'))->toIso8601String();
        try {
            $entrega = $this->api->criar($dados);
            return to_route('inicio', ['codigo' => $entrega['codigo']])
                ->with('aviso', "Entrega {$entrega['codigo']} criada.");
        } catch (RequestException $e) {
            if ($e->response->status() === 422) {
                $detalhe = $e->response->json('detail');
                return back()->withInput()->withErrors([
                    'prazo' => is_string($detalhe) ? $detalhe : 'Verifique as cidades e o prazo.',
                ], 'cadastro');
            }
            return $this->indisponivel($e);
        } catch (ConnectionException $e) {
            return $this->indisponivel($e);
        }
    }

    public function avancar(Request $request, string $codigo)
    {
        $dados = $request->validate([
            'estado' => ['required','in:em_rota,entregue'],
            'versao' => ['required','integer','min:1'],
            'nota' => ['nullable','string','max:180'],
        ], ['*' => 'Revise os dados do evento. A nota pode ter até 180 caracteres.']);
        $dados['versao'] = (int) $dados['versao'];
        $dados['nota'] ??= '';
        try {
            $this->api->avancar($codigo, $dados);
            return back()->with('aviso', "Entrega {$codigo} atualizada.");
        } catch (RequestException $e) {
            if ($e->response->status() === 409) {
                return back()->with('erro', $e->response->json('detail'));
            }
            if (in_array($e->response->status(), [404, 422], true)) {
                return back()->with('erro', 'Confira o código e os dados do evento.');
            }
            return $this->indisponivel($e);
        } catch (ConnectionException $e) {
            return $this->indisponivel($e);
        }
    }

    private function indisponivel(ConnectionException|RequestException $e)
    {
        $credencial = $e instanceof RequestException && $e->response->status() === 401;
        return response()->view('indisponivel', compact('credencial'), 503);
    }
}

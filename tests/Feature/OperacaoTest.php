<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OperacaoTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['rota.url' => 'http://api.test', 'rota.token' => 'chave-de-teste']);
        Http::preventStrayRequests();
    }

    public function test_envia_credencial_somente_ao_backend(): void
    {
        Http::fake(['api.test/v1/entregas*' => Http::response([
            'totais' => ['todas'=>0, 'em_rota'=>0, 'atrasadas'=>0, 'entregues'=>0],
            'itens'=>[], 'encontrados'=>0, 'paginas'=>0, 'pagina'=>1,
        ])]);
        $this->get('/?busca=Recife')->assertOk()->assertSee('Nenhuma entrega encontrada')
            ->assertDontSee('chave-de-teste');
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer chave-de-teste')
            && $r->url() === 'http://api.test/v1/entregas?busca=Recife');
    }

    public function test_converte_horario_de_brasilia_no_cadastro(): void
    {
        Http::fake(['api.test/v1/entregas' => Http::response(['codigo'=>'RT-1001'], 201)]);
        $this->post('/entregas', [
            'cliente'=>'Orla', 'origem'=>'Recife', 'destino'=>'Olinda', 'prazo'=>'2035-02-21T13:00',
        ])->assertRedirect('/?codigo=RT-1001');
        Http::assertSent(fn (Request $r) => $r['prazo'] === '2035-02-21T13:00:00-03:00');
    }

    public function test_rejeita_cidades_iguais_antes_de_chamar_a_api(): void
    {
        Http::fake();
        $this->post('/entregas', [
            'cliente'=>'Orla','origem'=>'Recife','destino'=>'Recife','prazo'=>'2035-02-21T13:00',
        ])->assertSessionHasErrorsIn('cadastro', ['destino']);
        Http::assertNothingSent();
    }

    public function test_nao_repete_evento_em_conflito(): void
    {
        Http::fake(['api.test/v1/entregas/RT-1001/eventos' => Http::response(['detail'=>'Versão antiga.'], 409)]);
        $this->from('/')->post('/entregas/RT-1001/eventos', [
            'versao'=>'2','estado'=>'entregue',
        ])->assertRedirect('/')->assertSessionHas('erro', 'Versão antiga.');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $r) => $r['versao'] === 2 && $r['nota'] === '');
    }

    public function test_indisponibilidade_nao_revela_resposta_da_api(): void
    {
        Http::fake(['api.test/*'=>Http::response('detalhes internos', 500)]);
        $this->get('/')->assertStatus(503)->assertSee('API indisponível')
            ->assertDontSee('detalhes internos');
    }

    public function test_credencial_invalida(): void
    {
        Http::fake(['api.test/*'=>Http::response([], 401)]);
        $this->get('/indicadores')->assertStatus(503)->assertSee('Acesso à API recusado');
    }
}

# Rota · Painel de entregas

[![Testes](https://github.com/Z41B4/rota-painel/actions/workflows/testes.yml/badge.svg)](https://github.com/Z41B4/rota-painel/actions)
[API em Python](https://github.com/Z41B4/rota-api) · [Tela de indicadores](docs/indicadores.png) · [Versão mobile](docs/entregas-390.png)

Um painel em **PHP e Laravel 13** para acompanhar a operação de uma transportadora. O operador localiza entregas com prazo vencido, consulta o histórico e registra uma coleta ou uma confirmação de recebimento. A tela de indicadores compara a pontualidade entre os trajetos.

![Painel Rota com a lista de entregas e o histórico do envio selecionado](docs/entregas-1366.png)

## Início rápido

Instale Git, Python 3.12 com `venv`, PHP 8.4.1 ou superior com cURL, mbstring e XML, e Composer 2. Clone os dois repositórios na mesma pasta e inicie o painel.

```bash
git clone https://github.com/Z41B4/rota-api.git
git clone https://github.com/Z41B4/rota-painel.git
cd rota-painel
python3 iniciar.py
```

No Windows, use `py -3.12 iniciar.py` na última linha. Se já tiver as duas pastas, basta executar o script dentro de `rota-painel`.

Abra [o painel local](http://127.0.0.1:9030). O script instala as dependências, gera a chave do Laravel, define um token temporário para os dois serviços e inicia a API na porta 9020. Na primeira execução, cria 24 entregas fictícias se o banco estiver vazio. Use Ctrl+C para parar. O banco persiste em `rota-api/rota.sqlite3`.

## Demonstração em dois minutos

1. Clique em **Em atraso**. O filtro exibe apenas pendências com prazo vencido.
2. Clique em **Nova entrega**, escolha cidades distintas e informe um prazo futuro no horário de Brasília.
3. Selecione **Iniciar rota**, registre uma observação e depois confirme o recebimento. O histórico exibe as três etapas.
4. Abra **Indicadores**. O percentual de pontualidade usa apenas entregas concluídas. Um traço indica um trecho sem conclusões.

O desenho de rota é ilustrativo. O sistema registra eventos manuais e não coleta localização por GPS.

## Integração

```mermaid
flowchart LR
    A[Navegador] -->|Formulários e CSRF| B[Laravel e Blade]
    B -->|HTTP com token Bearer| C[FastAPI]
    C -->|Transações| D[(SQLite)]
```

O cliente [RotaApi](app/Services/RotaApi.php) centraliza autenticação, tempo limite e chamadas HTTP. A API controla as transições de estado e o cálculo de atrasos. Se dois operadores enviarem o mesmo evento, o segundo recebe HTTP 409 e o painel pede que confira o histórico. O token permanece no servidor.

Para iniciar os serviços separadamente, siga o [guia da API](https://github.com/Z41B4/rota-api). Neste repositório, copie `.env.example` para `.env`, configure `ROTA_URL` com a URL base sem `/v1` e use o mesmo `ROTA_TOKEN` da API. Execute `composer install`, `php artisan key:generate` e `php artisan serve --port=9030`.

## Testes

- `composer test` executa os testes do Laravel com respostas HTTP simuladas. Eles cobrem validação, fuso horário, autenticação, conflito de versões e indisponibilidade.
- O [workflow de integração](.github/workflows/testes.yml) baixa os dois projetos, inicia os serviços e roda [o teste de navegador](tests/fluxo.py) contra a API real.

Para repetir o teste de navegador, use outro terminal com os serviços ativos e dados de demonstração. O teste cria uma entrega e altera seu estado.

```bash
python3 -m venv .venv
source .venv/bin/activate
python -m pip install playwright
python -m playwright install chromium
python tests/fluxo.py
```

## Escopo

O painel foi projetado para uso local. Ainda não há login de operador. Antes de publicar um serviço acessível pela internet, implemente autenticação de usuários, permissões, HTTPS e gestão de segredos.

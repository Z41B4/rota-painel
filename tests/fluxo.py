"""Teste de ponta a ponta. Use apenas com um banco de demonstração."""

import os
from datetime import UTC, datetime, timedelta

from playwright.sync_api import expect, sync_playwright


def testar(page):
    url = os.getenv("PAINEL_URL", "http://127.0.0.1:9030")
    page.set_default_timeout(5000)
    page.goto(url)
    expect(page.locator(".registro")).to_have_count(6)
    for width in [360, 390, 768, 1024, 1366]:
        page.set_viewport_size({"width": width, "height": 940})
        assert page.evaluate("document.documentElement.scrollWidth <= innerWidth"), (
            width
        )
        if width in (390, 1366) and os.getenv("CAPTURAR"):
            page.screenshot(path=f"docs/entregas-{width}.png", full_page=True)
    page.get_by_label("Próxima página").click()
    expect(page.locator("footer")).to_contain_text("2 de")
    page.locator(".kpi.laranja").click()
    expect(page.locator(".registro .atrasada").first).to_be_visible()
    page.get_by_label("Buscar entrega").fill("nenhum-resultado-123456")
    page.get_by_role("button", name="Buscar").click()
    expect(page.get_by_text("Nenhuma entrega encontrada")).to_be_visible()
    page.get_by_text("Limpar filtros").click()
    page.get_by_text("Indicadores", exact=True).click()
    expect(page.locator("table")).to_contain_text("Campinas")
    if os.getenv("CAPTURAR"):
        page.screenshot(path="docs/indicadores.png", full_page=True)
    page.goto(url)
    page.get_by_role("button", name="Nova entrega").click()
    page.get_by_label("Cliente", exact=True).fill("Horizonte Azul")
    page.get_by_label("Cidade de origem").fill("Maceió")
    page.get_by_label("Cidade de destino").fill("Recife")
    futuro = datetime.now(UTC) + timedelta(days=2)
    page.get_by_label("Prazo (horário de Brasília)").fill(
        futuro.strftime("%Y-%m-%dT%H:%M")
    )
    page.get_by_role("button", name="Criar entrega").click()
    expect(page.locator("aside")).to_contain_text("Horizonte Azul")
    page.get_by_role("button", name="Iniciar rota").click()
    page.get_by_label("Observação opcional").fill("Veículo liberado")
    page.get_by_role("button", name="Registrar como em rota").click()
    expect(page.locator("aside")).to_contain_text("Veículo liberado")
    page.get_by_role("button", name="Confirmar entrega").click()
    page.get_by_role("button", name="Registrar como entregue").click()
    expect(page.locator("aside li")).to_have_count(3)
    expect(page.locator("aside .badge")).to_have_text("Entregue")
    print("OK • cadastro, busca, filtros, paginação, indicadores e confirmação")


if __name__ == "__main__":
    with sync_playwright() as pw:
        browser = pw.chromium.launch(executable_path=os.getenv("CHROME_BIN"))
        testar(browser.new_page())
        browser.close()

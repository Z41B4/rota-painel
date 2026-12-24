"""Prepara o ambiente local e inicia o Rota Painel junto com o Rota API."""

import os
import secrets
import shutil
import subprocess
import sys
import time
from contextlib import ExitStack
from pathlib import Path
from urllib.error import URLError
from urllib.request import urlopen

PAINEL = Path(__file__).resolve().parent
API = PAINEL.parent / "rota-api"
PYTHON = API / ".venv" / ("Scripts/python.exe" if os.name == "nt" else "bin/python")
SERVICO = "http://127.0.0.1:9020"
WEB = "127.0.0.1:9030"


def preparar():
    if not (API / "app/main.py").is_file():
        sys.exit("Clone rota-api e rota-painel na mesma pasta.")
    composer = shutil.which("composer")
    if not composer or not shutil.which("php"):
        sys.exit("Instale PHP e Composer e coloque os dois no PATH.")
    if not PYTHON.exists():
        subprocess.run([sys.executable, "-m", "venv", ".venv"], cwd=API, check=True)
    subprocess.run(
        [PYTHON, "-m", "pip", "install", "-q", "-r", "requirements.txt"],
        cwd=API,
        check=True,
    )
    subprocess.run(
        [composer, "install", "--no-interaction", "--prefer-dist"],
        cwd=PAINEL,
        check=True,
    )
    if not (PAINEL / ".env").exists():
        shutil.copy(PAINEL / ".env.example", PAINEL / ".env")
    if "APP_KEY=\n" in (PAINEL / ".env").read_text():
        subprocess.run(["php", "artisan", "key:generate"], cwd=PAINEL, check=True)
    subprocess.run([PYTHON, "-m", "app.seed"], cwd=API, check=True)


def encerrar(processo):
    if processo.poll() is None:
        processo.terminate()
        try:
            processo.wait(timeout=5)
        except subprocess.TimeoutExpired:
            processo.kill()
            processo.wait()


def aguardar(processo, url):
    for _ in range(60):
        if processo.poll() is not None:
            break
        try:
            with urlopen(url, timeout=2) as pagina:
                if pagina.status == 200:
                    return
        except URLError:
            time.sleep(0.25)
    sys.exit(f"Falha ao iniciar {url}. Verifique as portas e os logs acima.")


def main():
    preparar()
    env = dict(
        os.environ,
        ROTA_TOKEN=secrets.token_hex(24),
        ROTA_URL=SERVICO,
        APP_URL="http://" + WEB,
    )
    with ExitStack() as pilha:
        api = subprocess.Popen(
            [PYTHON, "-m", "uvicorn", "app.main:app", "--port", "9020"],
            cwd=API,
            env=env,
        )
        pilha.callback(encerrar, api)
        aguardar(api, SERVICO + "/health")
        web = subprocess.Popen(["php", "-S", WEB, "-t", "public"], cwd=PAINEL, env=env)
        pilha.callback(encerrar, web)
        aguardar(web, "http://" + WEB)
        print(f"Abra http://{WEB} · Ctrl+C encerra os dois serviços.", flush=True)
        while web.poll() is None and api.poll() is None:
            time.sleep(1)
        sys.exit("Um serviço foi interrompido.")


if __name__ == "__main__":
    try:
        main()
    except KeyboardInterrupt:
        print("Operação encerrada.")

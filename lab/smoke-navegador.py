"""Recorre la interfaz académica real, comprueba el flujo y guarda capturas sin secretos."""
from pathlib import Path
import os
from playwright.sync_api import sync_playwright, expect

root = Path(__file__).resolve().parents[1]
env = dict(line.split('=', 1) for line in (root / '.env').read_text().splitlines() if line and not line.startswith('#') and '=' in line)
base = 'http://127.0.0.1:' + os.environ.get('LAB8_API_PORT', env.get('LAB8_API_PORT', '18080'))
password = env['LAB8_PASSWORD']
out = root / 'build' / 'evidencias-navegador'
out.mkdir(parents=True, exist_ok=True)
with sync_playwright() as pw:
    browser = pw.chromium.launch(headless=True)
    page = browser.new_page(viewport={'width': 1440, 'height': 1000}, locale='es-CO', timezone_id='America/Bogota')
    page.goto(base + '/academico.html', wait_until='networkidle')
    expect(page.locator('#login')).to_be_visible()
    page.screenshot(path=out/'01-login.png', full_page=True)
    def login(role):
        page.locator('#email').fill(role + '.lab8@example.test')
        page.locator('#password').fill(password)
        page.get_by_role('button', name='Ingresar').click()
        expect(page.locator('#app')).to_be_visible()
        expect(page.locator('#role')).to_contain_text(role)
    login('barbero')
    expect(page.locator('#services .service')).not_to_have_count(0)
    page.get_by_role('button', name='Consultar horarios').click()
    expect(page.locator('#time')).to_be_enabled()
    page.screenshot(path=out/'02-catalogo-horarios.png', full_page=True)
    page.locator('#client').fill('Cliente ficticio navegador')
    page.locator('#phone').fill('3000000000')
    page.locator('#create').click()
    expect(page.locator('#message')).to_contain_text('HTTP 201')
    expect(page.locator('#agenda')).to_contain_text('Cliente ficticio navegador')
    page.screenshot(path=out/'03-reserva-agenda.png', full_page=True)
    page.locator('#global').click()
    expect(page.locator('#agendaMsg')).to_contain_text('HTTP 403')
    page.screenshot(path=out/'04-barbero-403.png', full_page=True)
    page.locator('#logout').click()
    login('admin')
    page.locator('#global').click()
    expect(page.locator('#agendaMsg')).to_contain_text('HTTP 200')
    expect(page.locator('#agenda')).to_contain_text('Cliente ficticio navegador')
    page.screenshot(path=out/'05-agenda-administrador.png', full_page=True)
    browser.close()
print('Navegador Chromium: login, catálogo, disponibilidad, reserva persistida, agenda y autorización 403/200 verificados.')

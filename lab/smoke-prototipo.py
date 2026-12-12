"""Verificación HTTP del flujo completo contra Compose con datos ficticios."""
import datetime as dt
import json
import os
import pathlib
import urllib.error
import urllib.parse
import urllib.request

ROOT = pathlib.Path(__file__).resolve().parents[1]
ENV = dict(line.split('=', 1) for line in (ROOT / '.env').read_text().splitlines() if line and not line.startswith('#') and '=' in line)
BASE = 'http://127.0.0.1:' + os.environ.get('LAB8_API_PORT', ENV.get('LAB8_API_PORT', '18080'))
PASSWORD = ENV['LAB8_PASSWORD']

def call(path, expected=200, body=None, token=None):
    headers = {'Accept': 'application/json'}
    if body is not None: headers['Content-Type'] = 'application/json'
    if token: headers['Authorization'] = 'Bearer ' + token
    req = urllib.request.Request(BASE + path, headers=headers, data=json.dumps(body).encode() if body is not None else None)
    try:
        with urllib.request.urlopen(req, timeout=15) as res: code, response = res.status, res.read()
    except urllib.error.HTTPError as err: code, response = err.code, err.read()
    assert code == expected, f'{path}: esperado {expected}, recibido {code}'
    print(f'{path.split("?")[0]} → HTTP {code}', flush=True)
    return json.loads(response)

if __name__ == '__main__':
    with urllib.request.urlopen(BASE + '/academico.html', timeout=15) as r:
        assert r.status == 200 and 'Consultar catálogo'.encode() in r.read()
    call('/api/v1/salud')
    call('/api/v1/login', 401, {'email':'barbero.lab8@example.test','password':'incorrecta'})
    def login(role): return call('/api/v1/login', body={'email':role+'.lab8@example.test','password':PASSWORD})['token']
    barber = login('barbero')
    catalog = call('/api/v1/catalogo', token=barber)
    barbero, servicio = catalog['barbers'][0]['id'], catalog['services'][0]['id']
    day = dt.date.today() + dt.timedelta(days=1)
    while day.weekday() == 6: day += dt.timedelta(days=1)
    params = urllib.parse.urlencode({'barber_id':barbero,'service_id':servicio,'date':day.isoformat()})
    times = call('/api/v1/horarios?'+params, token=barber)['slots']
    assert times, 'No hay horario libre en el entorno de demostración'
    booking = {'barber_id':barbero,'service_id':servicio,'appointment_date':day.isoformat(),'appointment_time':times[0],'client_name':'Cliente ficticio CI','client_phone':'3000000000'}
    call('/api/v1/citas',401,booking)
    call('/api/v1/citas',422,{},barber)
    created = call('/api/v1/citas',201,booking,barber)['data']['id']
    call('/api/v1/citas',422,booking,barber)
    assert any(a['id']==created for a in call('/api/v1/citas',token=barber)['data'])
    call('/api/v1/admin/agenda',403,token=barber)
    admin = login('admin')
    assert any(a['id']==created for a in call('/api/v1/admin/agenda',token=admin)['data'])
    print('MVP: catálogo, horario, reserva persistida, agenda y roles verificados.')

"""Notice regression checks. Run only against a disposable installed database.
Use SCHOOL_TEST_API, SCHOOL_TEST_EMAIL and SCHOOL_TEST_PASSWORD as in integration.py.
"""
import datetime as dt
import os
import secrets
from integration import Client


def run():
    admin = Client(os.environ['SCHOOL_TEST_API'])
    public = Client(admin.base)
    admin.login(os.environ['SCHOOL_TEST_EMAIL'], os.environ['SCHOOL_TEST_PASSWORD'])
    today = dt.datetime.now(dt.timezone(dt.timedelta(hours=6))).date()
    suffix = secrets.token_hex(5)
    created = []
    checks = 0

    def check(value=True):
        nonlocal checks
        assert value
        checks += 1

    def listed(client, **params):
        return client.request('notices', params={'q': suffix, **params})['data']

    def on_home(notice_id, kind='notices'):
        return next((n for n in public.request('site')['data'][kind] if n['id'] == notice_id), None)

    try:
        payload = {'kind': 'notice', 'title': 'CRUD '+suffix, 'body': 'বাংলা notice body',
                   'published_at': today.isoformat(), 'status': 'published'}
        public.request('notices', 'POST', payload, expected=401); check()
        notice = admin.request('notices', 'POST', payload, expected=201)['data']
        nid = notice['id']; created.append(nid); route = 'notices/'+str(nid)
        check(on_home(nid)['title'] == payload['title'])
        check(len(listed(public)) == 1)
        check(len(listed(admin, scope='public')) == 1)
        admin.request(route, 'PATCH', {'title': 'Edited '+suffix, 'body': 'Updated বাংলা'}); check()
        check(on_home(nid)['title'] == 'Edited '+suffix)
        check(public.request(route)['data']['body'] == 'Updated বাংলা')
        admin.request(route, 'PATCH', {'status': 'draft'}); check()
        check(on_home(nid) is None)
        public.request(route, expected=404); check()
        admin.request(route, params={'scope':'public'}, expected=404); check()
        check(not listed(public))
        check(not listed(admin, scope='public'))
        check(len(listed(admin)) == 1)
        future = (today+dt.timedelta(days=2)).isoformat()
        admin.request(route, 'PATCH', {'status':'published', 'published_at':future}); check()
        check(on_home(nid) is None)
        public.request(route, expected=404); check()
        admin.request(route, params={'scope':'public'}, expected=404); check()
        admin.request(route, 'PATCH', {'published_at':today.isoformat(), 'kind':'news'}); check()
        check(on_home(nid) is None)
        check(on_home(nid, 'news')['body'] == 'Updated বাংলা')
        check(not listed(public, kind='notice'))
        check(len(listed(public, kind='news')) == 1)
        admin.request(route, 'PUT', payload); check()
        check(on_home(nid)['title'] == payload['title'])
        check(on_home(nid, 'news') is None)
        admin.request(route, 'PATCH', {'published_at':'2026-02-30'}, expected=422); check()
        admin.request(route, 'PATCH', {'title':''}, expected=422); check()
        admin.request(route, 'PATCH', {}, expected=422); check()
        admin.request('notices', 'DELETE', expected=405); check()
        public.request(route, 'DELETE', expected=401); check()
        check(on_home(nid)['title'] == payload['title'])
        admin.request(route, 'DELETE'); created.remove(nid); check()
        public.request(route, expected=404); check()
        admin.request(route, expected=404); check()
        check(on_home(nid) is None)
        check(not listed(public))
        print(f'PASS: {checks} notice API regression assertions.')
    finally:
        for nid in created:
            admin.request('notices/'+str(nid), 'DELETE')


if __name__ == '__main__':
    run()

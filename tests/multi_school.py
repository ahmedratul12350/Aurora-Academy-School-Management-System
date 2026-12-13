"""Exercise two installed school sites on disposable databases.
Set SCHOOL_TEST_API/EMAIL/PASSWORD for Shahid and AURORA_TEST_API/EMAIL/PASSWORD
for the second school. Each URL must use its own hostname. Uses the standard library.
"""
import datetime as dt
import os
import secrets
from integration import Client

def run():
    public = [Client(os.environ[prefix+'_TEST_API']) for prefix in ('SCHOOL','AURORA')]
    admins = [Client(client.base) for client in public]
    for admin, prefix in zip(admins, ('SCHOOL','AURORA')):
        admin.login(os.environ[prefix+'_TEST_EMAIL'], os.environ[prefix+'_TEST_PASSWORD'])
    keys = [client.request('health')['data']['school_key'] for client in public]
    assert keys[0] != keys[1]
    schools = [client.request('site')['data']['school'] for client in public]
    assert schools[0]['name_en'] != schools[1]['name_en']
    assert schools[0]['logo_url'] != schools[1]['logo_url']
    title = 'School isolation '+secrets.token_hex(6)
    day = dt.datetime.now(dt.timezone(dt.timedelta(hours=6))).date().isoformat()
    wrong_school = Client(public[1].base)
    wrong_school.token = admins[0].token
    wrong_school.request('dashboard', expected=401)
    wrong_school.request('notices','POST',{'title':title},expected=401)
    note = admins[0].request('notices','POST',{'title':title,'body':'For the first school only.',
                              'published_at':day,'status':'published'},expected=201)['data']
    route = 'notices/'+str(note['id'])
    try:
        assert any(n['title']==title for n in public[0].request('site')['data']['notices'])
        assert public[1].request('notices',params={'q':title})['data']==[]
        admins[0].request(route,'PATCH',{'title':title+' edited'})
        assert public[0].request(route)['data']['title']==title+' edited'
        assert public[1].request('notices',params={'q':title})['data']==[]
    finally:
        admins[0].request(route,'DELETE')
    public[0].request(route,expected=404)
    print('PASS: school identities, logos, credentials and notice create/read/update/delete isolation.')

if __name__=='__main__':
    run()

"""Exercise the real REST API against a disposable, installed school database.

SCHOOL_TEST_API, SCHOOL_TEST_EMAIL and SCHOOL_TEST_PASSWORD must be set.
This creates test records, including immutable payment receipts. Use a separate test database.
"""
import datetime as dt
import http.cookiejar
import json
import os
import secrets
import sys
import urllib.error
import urllib.parse
import urllib.request


class Client:
    def __init__(self, base):
        self.base = base
        self.token = None
        self.cookies = http.cookiejar.CookieJar()
        self.opener = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(self.cookies))

    def request(self, route, method='GET', data=None, expected=200, params=None, headers=None, raw=None):
        query = {'route': route, **(params or {})}
        url = self.base + ('&' if '?' in self.base else '?') + urllib.parse.urlencode(query)
        h = {'Accept': 'application/json'}
        if self.token:
            h['Authorization'] = 'Bearer ' + self.token
        if data is not None:
            h['Content-Type'] = 'application/json'
        h.update(headers or {})
        body = raw if raw is not None else json.dumps(data).encode() if data is not None else None
        request = urllib.request.Request(url, data=body, method=method, headers=h)
        try:
            response = self.opener.open(request, timeout=15)
        except urllib.error.HTTPError as error:
            response = error
        content = response.read()
        try:
            result = json.loads(content)
        except ValueError:
            result = content
        assert response.status == expected, (method, route, response.status, result)
        return result

    def login(self, email, password):
        result = self.request('auth/login', 'POST', {'email': email, 'password': password})
        self.token = result['access_token']
        assert len(self.token) == 64
        return result


def run(base, email, password):
    admin, public = Client(base), Client(base)
    suffix = secrets.token_hex(4)
    date = dt.date.today()
    day = date.isoformat()
    year = date.year
    password_for_test_accounts = secrets.token_urlsafe(15)
    count = 0

    def check(condition=True):
        nonlocal count
        assert condition
        count += 1

    check(public.request('health')['data']['database_connected'])
    public.request('students', expected=401); check()
    public.request('messages', expected=401); check()
    admin.login(email, password); check()
    check(admin.request('auth/me')['data']['role'] == 'admin')
    public.request('auth/login', 'POST', {'email': "' OR 1=1 --", 'password': 'wrong'}, expected=401); check()
    public.request('auth/register', 'POST', {'name':'Blocked role','email':f'bad-{suffix}@school.test','password':password_for_test_accounts,'role':'admin'}, expected=422); check()
    admin.request('teachers', 'POST', {}, expected=422); check()
    admin.request('teachers', 'POST', raw=b'{broken', headers={'Content-Type':'application/json'}, expected=400); check()

    class_id = admin.request('classes','POST',{'name':'API test '+suffix},expected=201)['data']['id']; check()
    teacher = admin.request('teachers','POST',{'name':'API Test Teacher '+suffix,'designation':'Teacher','published':1},expected=201)['data']
    check(any(r['id']==teacher['id'] for r in public.request('teachers',params={'q':suffix})['data']))
    admin.request('teachers/'+str(teacher['id']),'PATCH',{'designation':'Updated designation'}); check()
    check(admin.request('teachers/'+str(teacher['id']))['data']['designation']=='Updated designation')
    notice=admin.request('notices','POST',{'title':'API test notice '+suffix,'body':'Persisted UTF-8 বাংলা content','published_at':day,'status':'draft'},expected=201)['data']
    public.request('notices/'+str(notice['id']),expected=404); check()
    admin.request('notices/'+str(notice['id']),'PATCH',{'status':'published'}); check()
    check(public.request('notices/'+str(notice['id']))['data']['body'].endswith('বাংলা content'))
    admin.request('notices/'+str(notice['id']),'PUT',{'kind':'notice','title':'Replaced '+suffix,'body':'Replaced body','published_at':day,'status':'published'}); check()
    check(public.request('notices/'+str(notice['id']))['data']['title'].startswith('Replaced'))
    program=admin.request('programs','POST',{'class_id':class_id,'department':'General','session_year':year,'shift':'Morning','medium':'Bangla','application_fee':'100.00','opens_on':(date-dt.timedelta(days=1)).isoformat(),'closes_on':(date+dt.timedelta(days=30)).isoformat(),'active':1},expected=201)['data']; check()
    applicant = Client(base)
    applicant_email=f'applicant-{suffix}@school.test'
    applicant.request('auth/register','POST',{'name':'API Test Applicant','email':applicant_email,'password':password_for_test_accounts},expected=201); check()
    applicant.login(applicant_email,password_for_test_accounts); check()
    applicant.request('students',expected=403); check()
    application=applicant.request('applications','POST',{'program_id':program['id'],'student_name':'API Test Applicant','dob':'2014-01-01','guardian_name':'Test Guardian','phone':'01000000000','email':applicant_email,'address':'Test database only'},expected=201)['data']
    check(application['reference'].startswith('SMS-'))
    stranger=Client(base)
    stranger.request('applications/'+str(application['id']),expected=401); check()
    applicant.request('me/results',expected=403); check()
    admin.request('applications/'+str(application['id']),'PATCH',{'status':'accepted','admin_note':'API integration review'}); check()
    check(applicant.request('applications/'+str(application['id']))['data']['status']=='accepted')
    s1=admin.request('students','POST',{'student_id':'IT-'+suffix,'name':'API Test Student','class_id':class_id,'shift':'Morning','medium':'Bangla','email':f'student-{suffix}@school.test','password':password_for_test_accounts},expected=201)['data']; check()
    s2=admin.request('students','POST',{'student_id':'IT2-'+suffix,'name':'Other API Student','class_id':class_id,'shift':'Morning','medium':'Bangla','email':f'other-{suffix}@school.test','password':password_for_test_accounts},expected=201)['data']; check()
    student=Client(base);student.login('IT-'+suffix,password_for_test_accounts); check()
    check(student.request('me/dashboard')['data']['student']['id']==s1['id'])
    student.request('students/'+str(s2['id']),expected=403); check()
    student.request('notices/'+str(notice['id']),'DELETE',expected=403); check()
    student.request('auth/profile','PATCH',{'role':'admin'},expected=422); check()
    attendance=admin.request('attendance','POST',{'student_id':s1['id'],'date':day,'status':'present'},expected=201)['data']; check()
    check(student.request('me/attendance')['data'][0]['status']=='present')
    admin.request('attendance','POST',{'student_id':s1['id'],'date':day,'status':'absent'},expected=409); check()
    exam=admin.request('exams','POST',{'name':'API test exam','class_id':class_id,'session_year':year,'published':0},expected=201)['data']; check()
    result=admin.request('results','POST',{'student_id':s1['id'],'exam_id':exam['id'],'subject':'Mathematics','full_marks':'100.00','marks':'87.00','grade':'A+'},expected=201)['data']; check()
    check(student.request('me/results')['data']==[])
    admin.request('exams/'+str(exam['id']),'PATCH',{'published':1}); check()
    check(student.request('me/results')['data'][0]['marks']=='87.00')
    check(student.request('me/results',params={'student_id':s2['id']})['data'][0]['student_id']==s1['id'])
    admin.request('results/'+str(result['id']),'PATCH',{'marks':'101.00'},expected=422); check()
    message=public.request('messages','POST',{'name':'API Test Visitor','email':'visitor@school.test','subject':'Database integration','body':'Saved in the real messages table.'},expected=201)['data']; check()
    check(admin.request('messages/'+str(message['id']))['data']['status']=='unread')
    admin.request('messages/'+str(message['id']),'PATCH',{'status':'read'}); check()
    # Real multipart upload and streamed resource download.
    boundary='SchoolTestBoundary'+suffix
    content=b'Real uploaded school resource from the integration test.\n'
    multipart=(f'--{boundary}\r\nContent-Disposition: form-data; name="is_public"\r\n\r\n1\r\n--{boundary}\r\nContent-Disposition: form-data; name="file"; filename="resource.txt"\r\nContent-Type: text/plain\r\n\r\n'.encode()+content+f'\r\n--{boundary}--\r\n'.encode())
    upload=admin.request('files','POST',raw=multipart,headers={'Content-Type':'multipart/form-data; boundary='+boundary},expected=201)['data']; check()
    check(public.request('files/'+str(upload['id']))==content)
    resource=admin.request('resources','POST',{'title':'API resource '+suffix,'type':'syllabus','class_id':class_id,'session_year':year,'file_id':upload['id'],'published':1},expected=201)['data']; check()
    check(any(r['id']==resource['id'] for r in public.request('resources',params={'class_id':class_id})['data']))
    invoice=admin.request('invoices','POST',{'student_id':s1['id'],'title':'Integration fee','amount':'100.00','due_date':day},expected=201)['data']; check()
    admin.request('payments','POST',{'invoice_id':invoice['id'],'amount':'101.00','method':'cash','reference':'overpay','received_at':day},expected=422); check()
    payment=admin.request('payments','POST',{'invoice_id':invoice['id'],'amount':'10.00','method':'cash','reference':'receipt-'+suffix,'received_at':day},expected=201)['data']; check()
    admin.request('payments','POST',{'invoice_id':invoice['id'],'amount':'10.00','method':'cash','reference':'receipt-'+suffix,'received_at':day},expected=409); check()
    check(student.request('me/invoices')['data'][0]['status']=='partial')
    admin.request('payments','POST',{'invoice_id':invoice['id'],'amount':'90.00','method':'cash','reference':'balance-'+suffix,'received_at':day},expected=201); check()
    check(student.request('me/invoices')['data'][0]['status']=='paid')
    check(student.request('me/invoices')['data'][0]['paid_amount']=='100.00')
    admin.request('invoices/'+str(invoice['id']),'PATCH',{'amount':'200.00'},expected=409); check()
    admin.request('payments/'+str(payment['id']),'DELETE',expected=405); check()
    # Browser-cookie authentication must enforce CSRF and reject cross-origin writes.
    browser=Client(base);browser.login(email,password);browser.token=None
    browser.request('teachers/'+str(teacher['id']),'PATCH',{'designation':'CSRF blocked'},expected=403); check()
    csrf=browser.request('auth/csrf')['data']['csrf_token']
    browser.request('teachers/'+str(teacher['id']),'PATCH',{'designation':'CSRF verified'},headers={'X-CSRF-Token':csrf}); check()
    admin.request('teachers/'+str(teacher['id']),'PATCH',{'designation':'Cross origin'},headers={'Origin':'https://different.example'},expected=403); check()
    admin.request('teachers/'+str(teacher['id']),'DELETE'); check()
    public.request('teachers/'+str(teacher['id']),expected=404); check()
    admin.request('notices/'+str(notice['id']),'DELETE'); check()
    admin.request('messages/'+str(message['id']),'DELETE'); check()
    token=student.token
    student.request('auth/logout','POST',{}); check()
    student.token=token
    student.request('auth/me',expected=401); check()
    print(f'PASS: {count} integration assertions against PHP/MySQL REST endpoints.')
    return count


if __name__=='__main__':
    if '--run' not in sys.argv:
        raise SystemExit('Use --run with SCHOOL_TEST_API, SCHOOL_TEST_EMAIL and SCHOOL_TEST_PASSWORD. Use a disposable database.')
    run(os.environ['SCHOOL_TEST_API'],os.environ['SCHOOL_TEST_EMAIL'],os.environ['SCHOOL_TEST_PASSWORD'])

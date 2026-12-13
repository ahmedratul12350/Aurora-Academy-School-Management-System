"""Exercises the parent console on DISPOSABLE databases only.
Creates a test parent and child school (retained for inspection).
Set PARENT_TEST_URL, PARENT_TEST_EMAIL, PARENT_TEST_PASSWORD.
The same test origin must serve parent.php, setup.php and api/index.php.
"""
import http.cookiejar
import json
import os
import re
import secrets
import urllib.error
import urllib.parse
import urllib.request


class Console:
    def __init__(self, url):
        self.url = url
        self.opener = urllib.request.build_opener(
            urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))

    def request(self, path=None, data=None, host=None, expected=200):
        request = urllib.request.Request(
            self.url if path is None else urllib.parse.urljoin(self.url, path),
            data=None if data is None else urllib.parse.urlencode(data).encode(),
            headers={'Host': host} if host else {})
        try:
            response = self.opener.open(request, timeout=15)
        except urllib.error.HTTPError as error:
            response = error
        html = response.read().decode()
        assert response.status == expected, (response.status, html)
        return html

    def csrf(self, path=None, host=None):
        return re.search(r'name="csrf" value="([^"]+)"', self.request(path, host=host))[1]

    def action(self, action, **data):
        return self.request(data={'csrf': self.csrf(), 'action': action, **data})


def run():
    url = os.environ['PARENT_TEST_URL']
    owner = Console(url)
    html = owner.action('login', email=os.environ['PARENT_TEST_EMAIL'],
                        password=os.environ['PARENT_TEST_PASSWORD'])
    assert 'Register another child school' in html
    stranger = Console(url)
    html = stranger.action('login', email=os.environ.get('SCHOOL_TEST_EMAIL', 'nobody@invalid.test'),
                           password=os.environ.get('SCHOOL_TEST_PASSWORD', 'wrong password'))
    assert 'Email or password is incorrect.' in html
    assert 'Register another child school' not in html
    assert 'Refresh this page' in owner.request(data={'action': 'add_parent', 'name': 'Blocked', 'csrf': 'wrong'})
    suffix = secrets.token_hex(4)
    group = 'Registry test ' + suffix
    owner.action('add_parent', name=group)
    parent_id = re.search(r'<option value="(\d+)">' + re.escape(group) + r'</option>', owner.request())[1]
    key = 'test_' + suffix
    host = key.replace('_', '-') + '.localhost'
    name, database = 'Third school ' + suffix, 'registry_test_' + suffix
    school = dict(parent_id=parent_id, school_key=key, name=name, database=database,
                  hostname=host, local_only='1')
    html = owner.action('add_school', **school)
    assert name in html and database in html
    school_id = re.search(r'<tr><td><strong>' + re.escape(name) +
                          r'</strong>.*?name="id" value="(\d+)"', html, re.S)[1]
    html = owner.action('add_school', **(school | {'school_key': key+'_duplicate', 'hostname': 'duplicate-'+host}))
    assert 'already registered' in html
    assert '<code>'+key+'_duplicate</code>' not in html
    html = owner.action('add_domain', school_id=school_id, hostname='https://invalid.example/')
    assert 'without a scheme' in html
    assert 'already registered' in owner.action('add_domain', school_id=school_id, hostname=host)
    child = Console(url)
    child.request('api/index.php?route=health', host=host, expected=503)
    password = secrets.token_urlsafe(18)
    html = child.request('setup.php', {'csrf': child.csrf('setup.php',host), 'name': 'Third admin',
                         'email': 'third-'+suffix+'@invalid.test', 'password': password,
                         'confirm_password': password}, host)
    assert 'Your school is ready.' in html
    health = json.loads(child.request('api/index.php?route=health',host=host))['data']
    assert health['school_key'] == key and health['registry_connected']
    assert health['database_architecture'] == 'parent-registry/child-school'
    site = json.loads(child.request('api/index.php?route=site',host=host))['data']
    assert site['school']['name_en'] == name and not site['notices']
    alias = 'alias-'+host
    owner.action('add_domain',school_id=school_id,hostname=alias,local_only='1')
    assert json.loads(child.request('api/index.php?route=health',host=alias))['data']['school_key'] == key
    owner.action('toggle_school',id=school_id)
    child.request('api/index.php?route=health',host=host,expected=404)
    child.request('admin.php',host=alias,expected=404)
    owner.action('toggle_school',id=school_id)
    child.request('api/index.php?route=health',host=host)
    owner.action('toggle_parent',id=parent_id)
    child.request('api/index.php?route=health',host=host,expected=404)
    owner.action('toggle_parent',id=parent_id)
    child.request('api/index.php?route=health',host=host)
    html = owner.request()
    domain_id = re.search(r'<tr><td><code>'+re.escape(alias)+r'</code>.*?name="id" value="(\d+)"',html,re.S)[1]
    owner.action('toggle_domain',id=domain_id)
    child.request('api/index.php?route=health',host=alias,expected=404)
    child.request('api/index.php?route=health',host=host)
    owner.action('toggle_domain',id=domain_id)
    for invalid in ['unknown-registry-test.localhost','bad..localhost',host+':99999']:
        child.request('api/index.php?route=health',host=invalid,expected=404)
    child.request('parent.php',host=host,expected=404)
    owner.action('logout')
    assert 'Register another child school' not in owner.request()
    print('PASS: parent authentication/CSRF, school registration, duplicate guards, third-child setup, '
          'dynamic host routing, school/organization/domain suspension, unknown hosts and logout.')


if __name__ == '__main__':
    run()

"""Probe the pinned Dex in isolation. Never print codes, keys or tokens."""
import base64, hashlib, os, re, secrets, subprocess, tempfile, time
from urllib.parse import urljoin, urlsplit, parse_qs
import requests, bcrypt, json
from contextlib import contextmanager

@contextmanager
def dex():
    network='mcp-dex-'+secrets.token_hex(5)
    def docker(*args):
        return subprocess.check_output(['docker',*args],text=True).strip()
    docker('network','create',network)
    try:
        db=docker('run','--rm','-d','--network',network,'--network-alias','database',
                  '--tmpfs','/var/lib/postgresql','-e','POSTGRES_PASSWORD=fixture','postgres:18.7-alpine')
        try:
            for _ in range(60):
                if subprocess.run(['docker','exec',db,'pg_isready','-h','127.0.0.1','-U','postgres'],capture_output=True).returncode==0: break
                time.sleep(.15)
            with provider(network) as instance: yield instance
        finally: docker('stop','-t','1',db)
    finally: docker('network','rm',network)

@contextmanager
def provider(network):
    password = secrets.token_hex()
    with tempfile.TemporaryDirectory() as tmp:
        path = tmp+'/config.yaml'
        with open(path,'w') as f:
            f.write('''issuer: http://127.0.0.1:55386/dex
storage:
  type: postgres
  config:
    host: database
    database: postgres
    user: postgres
    password: fixture
    ssl:
      mode: disable
web:
  http: 0.0.0.0:5556
oauth2:
  skipApprovalScreen: true
  grantTypes: [authorization_code, refresh_token]
staticClients:
  - id: local-adapter
    name: Isolated adapter
    public: true
    redirectURIs: [http://127.0.0.1:33418/callback]
  - id: claude
    name: Claude
    public: true
    redirectURIs: [http://localhost:33418/callback]
enablePasswordDB: true
staticPasswords:
  - email: owner@example.org
    username: owner
    userID: 00000000-0000-7000-8000-000000000001
    hash: '''+bcrypt.hashpw(password.encode(),bcrypt.gensalt()).decode()+'\n')
        cid=subprocess.check_output(['docker','run','--rm','-d','--network',network,'-p','127.0.0.1:55386:5556','-v',path+':/etc/dex/test.yaml:ro','dexidp/dex:v2.46.1','dex','serve','/etc/dex/test.yaml'],text=True).strip()
        try:
            s=requests.Session()
            s.request=__import__('functools').partial(s.request,timeout=8)
            for _ in range(50):
                try:
                    metadata=s.get('http://127.0.0.1:55386/dex/.well-known/openid-configuration').json()
                    break
                except requests.RequestException: time.sleep(.1)
            else: raise RuntimeError('Dex startup failed')
            yield s,metadata,password
        finally: subprocess.run(['docker','stop','-t','1',cid],stdout=subprocess.DEVNULL,check=True)

def login(s,m,password,resource):
    verifier=secrets.token_urlsafe(48)
    challenge=base64.urlsafe_b64encode(hashlib.sha256(verifier.encode()).digest()).decode().strip('=')
    params=dict(client_id='claude',redirect_uri='http://localhost:33418/callback',resource=resource)
    page=s.get(m['authorization_endpoint'],params=dict(**params,response_type='code',scope='openid email profile offline_access',state=secrets.token_hex(),code_challenge_method='S256',code_challenge=challenge))
    form=re.search(r'<form[^>]+action="([^"]+)"',page.text)
    import html
    r=s.post(urljoin(page.url,html.unescape(form[1]) if form else page.url),data=dict(login='owner@example.org',password=password),allow_redirects=False)
    for _ in range(5):
        dest=urljoin(r.url,r.headers['Location'])
        if dest.startswith(params['redirect_uri']+'?'): break
        assert dest.startswith(m['issuer']+'/')
        r=s.get(dest,allow_redirects=False)
    code=parse_qs(urlsplit(dest).query)['code'][0]
    return s.post(m['token_endpoint'],data=dict(**params,grant_type='authorization_code',code=code,code_verifier=verifier)).json()

def claims(jwt):
    return json.loads(base64.urlsafe_b64decode(jwt.split('.')[1]+'==='))
if __name__=='__main__':
    with dex() as (s,m,p):
        print('PKCE',m.get('code_challenge_methods_supported'))
        resource='https://admin.example.org/mcp'
        tokens=login(s,m,p,resource)
        for k in ['access_token','id_token']:
            c=claims(tokens[k])
            print(k,sorted(c),c['aud'],c.get('email_verified'))
        time.sleep(2)
        renewed=requests.post(m['token_endpoint'],data=dict(client_id='claude',grant_type='refresh_token',refresh_token=tokens['refresh_token'],resource=resource),timeout=10).json()
        print('renewed audience',claims(renewed['access_token'])['aud'])

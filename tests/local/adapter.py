"""Loopback-only resource-token adapter prototype for the isolated Dex fixture."""
import base64, hashlib, json, os, secrets, threading, time
from http.server import BaseHTTPRequestHandler, HTTPServer
from urllib.parse import parse_qs, urlencode, urlsplit
import requests
import jwt
from cryptography.hazmat.primitives.asymmetric import rsa

HOST, PORT = '127.0.0.1', 33418
CLIENT, CALLBACK = 'admin-mcp-local', 'http://127.0.0.1:33419/callback'
UPSTREAM_CB = f'http://127.0.0.1:{PORT}/callback'
ISSUER = 'http://127.0.0.1:55386/dex'
RESOURCE = 'http://127.0.0.1:55387/mcp'
KEY = rsa.generate_private_key(public_exponent=65537, key_size=2048)
KID = secrets.token_hex(8)
codes, pending, refreshes = {}, {}, {}

def b64(data): return base64.urlsafe_b64encode(data).decode().rstrip('=')
def metadata():
    return {'issuer': 'http://127.0.0.1:33418', 'authorization_endpoint': 'http://127.0.0.1:33418/authorize',
            'token_endpoint': 'http://127.0.0.1:33418/token', 'jwks_uri': 'http://127.0.0.1:33418/keys',
            'response_types_supported': ['code'], 'grant_types_supported': ['authorization_code', 'refresh_token'],
            'code_challenge_methods_supported': ['S256'], 'scopes_supported': ['openid', 'email', 'offline_access']}

def exchange(params):
    response=requests.post(ISSUER+'/token', data={'client_id':'local-adapter','resource':RESOURCE,**params},timeout=12,allow_redirects=False)
    response.raise_for_status()
    tokens=response.json()
    jwks=requests.get(ISSUER+'/keys',timeout=3).json()
    kid=jwt.get_unverified_header(tokens['id_token'])['kid']
    key=next(jwt.PyJWK.from_dict(k) for k in jwks['keys'] if k.get('kid')==kid).key
    claims=jwt.decode(tokens['id_token'],key,algorithms=['RS256'],audience='local-adapter',issuer=ISSUER,
                      options={'require':['exp','iat','sub','email']})
    if claims.get('email_verified') is not True: raise ValueError('unverified')
    return claims['email'],claims['sub'],tokens['refresh_token']

def access(email,subject):
    now = int(time.time())
    return jwt.encode({'iss': metadata()['issuer'], 'aud': RESOURCE, 'sub': subject, 'email': email,
        'email_verified': True, 'iat': now, 'exp': now + 300}, KEY, algorithm='RS256', headers={'kid': KID})

class Handler(BaseHTTPRequestHandler):
    def log_message(self, *_): pass
    def send(self, status, body, content='application/json'):
        raw = body if isinstance(body, bytes) else (json.dumps(body).encode() if content == 'application/json' else body.encode())
        self.send_response(status); self.send_header('Cache-Control','no-store'); self.send_header('Content-Type', content); self.send_header('Content-Length', str(len(raw))); self.end_headers(); self.wfile.write(raw)
    def query(self): return {k: v[0] for k, v in parse_qs(urlsplit(self.path).query).items()}
    def do_GET(self):
        if self.path.startswith('/.well-known/openid-configuration'):
            self.send(200, metadata()); return
        if self.path == '/keys':
            numbers = KEY.public_key().public_numbers()
            self.send(200, {'keys': [{'kty':'RSA','use':'sig','alg':'RS256','kid':KID,'n':b64(numbers.n.to_bytes((numbers.n.bit_length()+7)//8,'big')),'e':b64(numbers.e.to_bytes((numbers.e.bit_length()+7)//8,'big'))}]}); return
        if self.path.startswith('/authorize'):
            q=self.query()
            if q.get('client_id') != CLIENT or q.get('redirect_uri') != CALLBACK or q.get('response_type') != 'code' or q.get('resource') != RESOURCE or q.get('code_challenge_method') != 'S256' or not q.get('code_challenge') or not q.get('state'):
                self.send(400, {'error':'invalid_request'}); return
            state=secrets.token_urlsafe(24); pending[state]=q
            verifier=secrets.token_urlsafe(48); pending[state]['_up_verifier']=verifier
            challenge=b64(hashlib.sha256(verifier.encode()).digest())
            params={'client_id':'local-adapter','redirect_uri':UPSTREAM_CB,'response_type':'code','scope':'openid email profile offline_access','state':state,'code_challenge':challenge,'code_challenge_method':'S256','resource':RESOURCE}
            self.send_response(302); self.send_header('Location',ISSUER+'/auth?'+urlencode(params)); self.end_headers(); return
        if self.path.startswith('/callback'):
            q=self.query(); outer=pending.pop(q.get('state',''),None)
            if not outer or not q.get('code'):
                self.send(400, {'error':'invalid_grant','state_received':bool(q.get('state')),'state_known':bool(outer),'code_received':bool(q.get('code'))}); return
            try:
                identity=exchange({'grant_type':'authorization_code','redirect_uri':UPSTREAM_CB,
                                   'code':q['code'],'code_verifier':outer['_up_verifier']})
            except Exception:
                self.send(401, {'error':'upstream_auth_failed'}); return
            code=secrets.token_urlsafe(32)
            codes[code]=(outer,identity,time.monotonic()+60)
            target=outer['redirect_uri']+'?'+urlencode({'code':code,'state':outer['state']})
            self.send_response(302); self.send_header('Location',target); self.end_headers(); return
        self.send(404, {'error':'not_found'})
    def do_POST(self):
        if self.path != '/token': self.send(404, {'error':'not_found'}); return
        p=parse_qs(self.rfile.read(int(self.headers.get('Content-Length','0'))).decode()); p={k:v[0] for k,v in p.items()}
        if p.get('client_id') != CLIENT: self.send(401, {'error':'invalid_client'}); return
        if p.get('resource') != RESOURCE: self.send(400, {'error':'invalid_target'}); return
        if p.get('grant_type') == 'authorization_code':
            item=codes.pop(p.get('code',''),None)
            if not item: self.send(400, {'error':'invalid_grant'}); return
            outer,(email,subject,upstream),expires=item
            if expires < time.monotonic() or p.get('redirect_uri') != CALLBACK or not secrets.compare_digest(b64(hashlib.sha256(p.get('code_verifier','').encode()).digest()),outer['code_challenge']):
                self.send(400, {'error':'invalid_grant'}); return
            deadline=time.monotonic()+3600
        elif p.get('grant_type') == 'refresh_token':
            item=refreshes.pop(p.get('refresh_token',''),None)
            if not item or item[2] < time.monotonic():
                self.send(400, {'error':'invalid_grant'}); return
            previous,upstream,deadline=item
            try:
                email,subject,upstream=exchange({'grant_type':'refresh_token','refresh_token':upstream})
                if subject != previous: raise ValueError('wrong subject')
            except Exception:
                self.send(400, {'error':'invalid_grant'}); return
        else: self.send(400, {'error':'unsupported_grant_type'}); return
        rt=secrets.token_urlsafe(32)
        refreshes[rt]=(subject,upstream,deadline)
        self.send(200, {'access_token':access(email,subject),'token_type':'Bearer','expires_in':300,'refresh_token':rt,'scope':'openid email offline_access'})

def serve(): HTTPServer((HOST, PORT), Handler).serve_forever()
if __name__ == '__main__': serve()

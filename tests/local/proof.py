"""Run the adapter against the real, isolated Dex fixture; print only pass/fail facts."""
import base64, hashlib, html, re, secrets, subprocess, sys, threading
from urllib.parse import urljoin, urlsplit, parse_qs
import requests
from dex import dex
import adapter

def run():
    with dex() as (session, discovery, password):
        thread=threading.Thread(target=adapter.serve,daemon=True); thread.start()
        base='http://127.0.0.1:33418'; verifier=secrets.token_urlsafe(48)
        for _ in range(50):
            try:
                session.get(base+'/.well-known/openid-configuration',timeout=.2); break
            except requests.RequestException:
                import time; time.sleep(.05)
        else: raise RuntimeError('Adapter did not start.')
        challenge=base64.urlsafe_b64encode(hashlib.sha256(verifier.encode()).digest()).decode().rstrip('=')
        state=secrets.token_urlsafe(18)
        response=session.get(base+'/authorize',params={'client_id':adapter.CLIENT,'redirect_uri':adapter.CALLBACK,'response_type':'code','scope':'openid email offline_access','state':state,'resource':adapter.RESOURCE,'code_challenge_method':'S256','code_challenge':challenge},allow_redirects=False)
        assert response.status_code==302
        response=session.get(response.headers['Location'])
        form=re.search(r'<form[^>]+action="([^"]+)"',response.text)
        response=session.post(urljoin(response.url,html.unescape(form[1]) if form else response.url),data={'login':'owner@example.org','password':password},allow_redirects=False)
        for _ in range(5):
            if 'Location' not in response.headers:
                try: flags=response.json()
                except Exception: flags={}
                raise RuntimeError(f'Login callback failed: HTTP {response.status_code}, path {urlsplit(response.url).path}, flags {flags}.')
            target=urljoin(response.url,response.headers['Location'])
            if target.startswith(adapter.CALLBACK+'?'): break
            response=session.get(target,allow_redirects=False)
        callback=parse_qs(urlsplit(target).query)
        assert callback['state'][0]==state
        token=session.post(base+'/token',data={'client_id':adapter.CLIENT,'grant_type':'authorization_code','code':callback['code'][0],'redirect_uri':adapter.CALLBACK,'code_verifier':verifier,'resource':adapter.RESOURCE}).json()
        assert token['token_type']=='Bearer' and token['scope']=='openid email offline_access'
        assert session.post(base+'/token',data={'client_id':adapter.CLIENT,'grant_type':'refresh_token','refresh_token':token['refresh_token'],'resource':'https://other.invalid/mcp'}).status_code==400
        refresh=session.post(base+'/token',data={'client_id':adapter.CLIENT,'grant_type':'refresh_token','refresh_token':token['refresh_token'],'resource':adapter.RESOURCE}).json()
        assert refresh.get('access_token') and refresh['refresh_token'] != token['refresh_token']
        assert session.post(base+'/token',data={'client_id':adapter.CLIENT,'grant_type':'refresh_token','refresh_token':token['refresh_token'],'resource':adapter.RESOURCE}).status_code==400
        cmd=['php','-r',"require 'vendor/autoload.php'; $g=new App\\Infrastructure\\Auth\\Guard('http://127.0.0.1:33418','http://127.0.0.1:55387/mcp','owner@example.org',Symfony\\Component\\HttpClient\\HttpClient::create(),sys_get_temp_dir().'/admin-mcp-proof-keys.json',['http://127.0.0.1:55387/mcp']); $p=$g->authenticate('Bearer '.getenv('TEST_TOKEN')); echo $p->owner; "]
        import os
        env=dict(os.environ,TEST_TOKEN=refresh['access_token'])
        checked=subprocess.run(cmd,capture_output=True,text=True,env=env)
        if checked.returncode: raise RuntimeError('PHP Guard rejected adapter token: '+next((line for line in checked.stderr.splitlines() if 'Exception' in line), 'unknown exception'))
        assert checked.stdout=='owner@example.org'
        if '--integration' in sys.argv:
            subprocess.run(['node','tests/local/check.mjs'],input=refresh['access_token'],text=True,check=True,
                           env=dict(os.environ,ADAPTER_ISSUER=base))
        print('Dex authorization + PKCE: PASS')
        print('Adapter resource-bound access token + refresh: PASS')
        print('PHP Guard accepted adapter token for configured owner/resource: PASS')
if __name__=='__main__': run()

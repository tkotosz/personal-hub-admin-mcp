import {createServer} from 'node:http';
import {generateKeyPairSync,sign,randomBytes} from 'node:crypto';
import {execFileSync,spawn} from 'node:child_process';
import {readFileSync} from 'node:fs';
import {resolve} from 'node:path';
import {setTimeout as delay} from 'node:timers/promises';
import assert from 'node:assert/strict';
import {Client} from '@modelcontextprotocol/sdk/client/index.js';
import {StreamableHTTPClientTransport} from '@modelcontextprotocol/sdk/client/streamableHttp.js';

const {privateKey,publicKey}=generateKeyPairSync('rsa',{modulusLength:2048});
const key={...publicKey.export({format:'jwk'}),kid:'k',alg:'RS256',use:'sig'};
const identity=createServer((req,res)=>{
  res.setHeader('content-type','application/json');
  res.end(JSON.stringify(req.url==='/keys'?{keys:[key]}:{issuer,jwks_uri:issuer+'/keys'}));
});
await new Promise(ok=>identity.listen(0,'127.0.0.1',ok));
const issuer='http://127.0.0.1:'+identity.address().port;
const resource='http://127.0.0.1:55387/mcp';
const b64=obj=>Buffer.from(JSON.stringify(obj)).toString('base64url');
function token(aud){
  const now=Math.floor(Date.now()/1000);
  const payload=b64({alg:'RS256',kid:'k'})+'.'+b64({iss:issuer,aud,iat:now,exp:now+120,email:'owner@example.org',email_verified:true,sub:'one'});
  return payload+'.'+sign('RSA-SHA256',Buffer.from(payload),privateKey).toString('base64url');
}
// the identity provider names its client in the audience; the Dex adapter proof binds tokens to the resource
const agentClient=process.env.ADAPTER_ISSUER ? resource : 'claude';
const auth='Bearer '+(process.env.ADAPTER_ISSUER ? readFileSync(0,'utf8') : token(agentClient));
const env={...process.env,HUB_GATEWAY_CONFIG:resolve(process.env.HUB_DIR??'../personal-hub','platform/gateways/admin/gateway.config.ts'),
  MCP_RESOURCE:resource,MCP_CLIENTS:agentClient,IDENTITY_ISSUER:process.env.ADAPTER_ISSUER??issuer,ADMIN_EMAIL:'owner@example.org',OWNER_ZONE:'Europe/Budapest',
  GATEWAY_SECRET:randomBytes(32).toString('hex'),MCP_MANIFEST:resolve('var/test/manifest.json')};
const compose=(...args)=>execFileSync('docker',['compose','-p','admin-mcp-check-'+process.pid,'-f','tests/local/compose.yaml',...(env.REAL_AUTOMATIONS?['-f','tests/local/automations.yaml']:[]),...args],{env,encoding:'utf8'}).trim();
const wait=async url=>{
  for(let i=0;i<80;i++){
    if((await fetch(url,{signal:AbortSignal.timeout(800)}).catch(()=>null))?.ok) return;
    await delay(200);
  }
  throw Error('Not ready '+url);
};
let php,logs='';
try {
  compose('up','-d');
  const hive='http://'+compose('port','gateway','4000');
  await wait(hive+'/readiness');
  env.GATEWAY_URL=hive+'/internal/admin-mcp/graphql';
  php=spawn('php',['-d','display_errors=0','-S','127.0.0.1:55387','public/index.php'],{env,stdio:['ignore','ignore','pipe']});
  php.stderr.on('data',data=>logs+=data);
  await wait(new URL('/ready',resource));
  const post=(authorization,body,headers={})=>fetch(resource,{method:'POST',headers:{authorization,'content-type':'application/json',accept:'application/json, text/event-stream',...headers},body:JSON.stringify({jsonrpc:'2.0',id:1,...body})});
  const list={method:'tools/list',params:{}};
  for(const credential of ['', 'Bearer '+token('admin'),'Bearer '+token('public'),'Bearer '+token(agentClient===resource ? 'claude' : resource)]){
    const denied=await post(credential,list);
    assert.equal(denied.status,401);
    assert.match(denied.headers.get('www-authenticate'),/oauth-protected-resource\/mcp/);
  }
  assert.equal((await post(auth,list,{origin:'https://evil.example'})).status,403);
  assert.equal((await fetch(resource)).status,405);
  const metadata=await (await fetch(new URL('/.well-known/oauth-protected-resource/mcp',resource))).json();
  assert.equal(metadata.resource,resource);
  for(const protocolVersion of ['2024-11-05','2025-03-26','2025-06-18','2025-11-25']){
    const r=await post(auth,{method:'initialize',params:{protocolVersion,capabilities:{},clientInfo:{name:'test',version:'1'}}});
    const reply=await r.text();
    assert.ok(reply.includes(protocolVersion),reply);
  }
  const version='2026-07-28';
  const modern=await post(auth,{method:'tools/list',params:{_meta:{'io.modelcontextprotocol/protocolVersion':version,'io.modelcontextprotocol/clientCapabilities':{}}}},
    {'Mcp-Method':'tools/list','MCP-Protocol-Version':version});
  const body=await modern.text();
  assert.ok(body.includes('"search"'),body.slice(0,200));
  const client=new Client({name:'hub-test',version:'1.0'});
  await client.connect(new StreamableHTTPClientTransport(new URL(resource),{requestInit:{headers:{Authorization:auth}}}));
  const listed=await client.listTools();
  assert.equal(listed.tools.length,7);
  const call=async(name,args)=>{
    const result=await client.callTool({name,arguments:args});
    assert.ok(!result.isError,JSON.stringify(result.content));
    assert.deepEqual(result.structuredContent,JSON.parse(result.content[0].text));
    console.log(name,Buffer.byteLength(JSON.stringify(result)),'bytes');
    return result.structuredContent;
  };
  const page=await call('search',{query:'fixture-bike'});
  assert.equal(page.nodes[0].documentId,'1');
  assert.equal((await call('search',{query:'fixture-bike',after:page.pageInfo.endCursor})).nodes[0].documentId,'2');
  const [a,b]=await Promise.all([call('activity_statistics',{groupBy:'YEAR'}),call('get_spending',{groupBy:'YEAR'})]);
  assert.equal(a.activityTotals[0].distanceMeters,1234.5);
  assert.equal(b.itemSpending[0].totals[0].amount,'1.20');
  const record=await call('set_reminder',{title:'Dentist',date:'2090-01-15',time:'09:00',key:'first'});
  const replay=await call('set_reminder',{title:'Dentist',date:'2090-01-15',time:'09:00',key:'first'});
  assert.equal(replay.reminder.id,record.reminder.id);
  const target={id:record.reminder.id,occurrence:record.reminder.occurrence};
  const agenda=await call('get_agenda',{from:'2090-01-01',to:'2090-01-31'});
  assert.equal(agenda.nodes[0].id,target.id);
  const snoozed=await call('snooze_reminder',{...target,until:'2090-01-15T11:00:00Z'});
  await call('complete_reminder',{...target,occurrence:snoozed.reminder.occurrence});
  const stale=await client.callTool({name:'complete_reminder',arguments:{...target,occurrence:'old'}});
  assert.equal(stale.isError,true);
  assert.match(stale.content[0].text,/conflict/);
  const metrics=await (await fetch(new URL('/metrics',resource))).text();
  assert.match(metrics,/admin_mcp_calls_total\{tool="complete_reminder",outcome="conflict"\}/);
  await assert.rejects(client.callTool({name:'search',arguments:{query:'any',graphql:'{foo}'}}));
  await client.close();
  for(const sensitive of [auth,env.GATEWAY_SECRET,'fixture-bike','Dentist']) assert.ok(!logs.includes(sensitive));
  console.log('Authenticated MCP client through Hive passed');
} catch(error) {
  console.error(logs.split('\n').filter(l=>!l.includes('Accepted')&&!l.includes('Closing')).slice(-6));
  throw error;
} finally {
  php?.kill();
  identity.close();
  compose('down','-t','1','-v');
}

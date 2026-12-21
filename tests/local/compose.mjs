import {composeServices} from '@theguild/federation-composition';
import {parse} from 'graphql';
import {readFileSync,writeFileSync} from 'node:fs';
const sources=process.argv.slice(2);
const result=composeServices((sources.length ? sources : ['tests/fixtures/admin.graphql']).map((path,i)=>({
    name:'service'+i, url:process.env.REAL_AUTOMATIONS && path.includes('personal-hub-automations/') ? 'http://automations:8080/graphql/admin' : 'http://fixture:8080/graphql', typeDefs:parse(readFileSync(path,'utf8'))
})));
if(result.errors?.length) throw Error(result.errors.map(e=>e.message).join('\n'));
writeFileSync('var/test/admin.graphql',result.supergraphSdl);
writeFileSync('var/test/admin.schema.graphql',result.publicSdl);

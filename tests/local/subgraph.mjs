import {createServer} from 'node:http';
import {readFileSync} from 'node:fs';
import {buildSchema, graphql} from 'graphql';
const schema = buildSchema(readFileSync('schema.graphql','utf8'));
const row={id:'r1',title:'Dentist',date:'2027-01-15',occurrence:'jan',dueAt:'2027-01-15T08:00:00Z',status:'OPEN',revision:1,source:'owner',sourceRevision:1,key:'first',definition:{}};
const pageInfo={hasNextPage:false,endCursor:null};
const rootValue={
  search:({after,query})=>({nodes:[{service:'inventory',type:'item',documentId:after?'2':'1',title:query,titleParts:[{text:query,match:true}],link:'/inventory',snippet:[],foundBy:['WORDS']}],
    totalCount:2,meaningSkipped:false,pageInfo:after?pageInfo:{hasNextPage:true,endCursor:'next'}}),
  brainSearch:()=>({hits:[],total:0,meaningSkipped:false}),
  activityTotals:()=>[{key:'2026',count:3,distanceMeters:1234.5,durationSeconds:456,elevationGainMeters:20}],
  itemSpending:()=>[{year:2026,itemCount:2,totals:[{amount:'1.20',currency:'EUR'},{amount:'500',currency:'HUF'}]}],
  automationAgenda:()=>({nodes:[row],totalCount:1,userErrors:[],pageInfo}),
  createAutomationReminder:({definition,key})=>({reminder:{...row,...definition,definition,key},userErrors:[]}),
  doneAutomationReminder:({occurrence})=>occurrence==='jan'?{reminder:{...row,status:'done'},userErrors:[]}:
    {userErrors:[{path:['occurrence'],code:'INVALID_REMINDER',message:'changed'}]},
  snoozeAutomationReminder:({until})=>({reminder:{...row,snoozedUntil:until},userErrors:[]})
};
createServer(async(req,res)=>{
  if(req.headers.authorization!=='Bearer fake-fixture-owner'||!req.headers['x-correlation-id']) return res.writeHead(403).end();
  let body=''; for await(const part of req) body+=part;
  const {query,variables}=JSON.parse(body);
  const result=await graphql({schema,source:query,rootValue,variableValues:variables});
  res.writeHead(200,{'content-type':'application/json'}).end(JSON.stringify(result));
}).listen(8080);

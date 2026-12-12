import test from 'node:test';import assert from 'node:assert/strict';import fs from 'node:fs';import vm from 'node:vm';
const source=fs.readFileSync('plugin/bookwell-pwa/assets/sw.js','utf8');
// PHP gettext documents are accepted separately by real WordPress checks.
const pages={en:'<html lang="en-US"><p>PUBLIC OFFLINE FIXTURE EN</p></html>',ar:'<html lang="ar" dir="rtl"><p>PUBLIC OFFLINE FIXTURE AR</p></html>'};
function worker(fetch){const handlers={};vm.runInNewContext(source,{self:{location:{origin:'https://booking.aladdinpop.com'},addEventListener:(name,fn)=>handlers[name]=fn,skipWaiting(){},clients:{claim(){}}},URL,Response,fetch,bookwellOfflinePages:pages});return handlers;}
test('worker does not intercept APIs, mutations, admin or foreign origins',()=>{const handlers=worker(()=>{throw Error('unexpected fetch');});for(const [url,method,mode] of [['/wp-json/bookwell-clinic/v1/me','GET','cors'],['/app/','POST','navigate'],['/wp-admin/','GET','navigate'],['https://other.test/app/','GET','navigate']])handlers.fetch({request:{url:new URL(url,'https://booking.aladdinpop.com').href,method,mode},respondWith(){assert.fail('Private request intercepted');}});});
test('online clinic navigation remains network-only and unchanged',async()=>{const response=new Response('network');const handlers=worker(async()=>response);let result;handlers.fetch({request:{url:'https://booking.aladdinpop.com/app/',method:'GET',mode:'navigate'},respondWith(p){result=p;}});assert.equal(await result,response);assert.doesNotMatch(source,/caches\.|indexedDB|localStorage/);});
test('offline navigation selects only the public gettext document for the URL locale',async()=>{
 for(const [path,language] of [['/app/','en'],['/ar/app/?email=private@example.invalid','ar']]){
  const handlers=worker(async()=>{throw Error('offline');});let result;
  handlers.fetch({request:{url:'https://booking.aladdinpop.com'+path,method:'GET',mode:'navigate'},respondWith(p){result=p;}});
  const response=await result;assert.equal(response.status,503);assert.equal(response.headers.get('cache-control'),'no-store');assert.match(response.headers.get('content-security-policy'),/default-src 'none'/);assert.equal(await response.text(),pages[language]);
 }
});

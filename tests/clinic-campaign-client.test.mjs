import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
const source=fs.readFileSync(new URL('../plugin/bookwell-downloads/assets/clinic-campaign.js',import.meta.url),'utf8');
const slug='clinic-aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
async function run({valid=true,status=200,name='Synthetic public clinic',endpoint='/wp-json/bookwell-downloads/v1/clinic-context',android=true}={}){
 const calls=[],label={textContent:'',dataset:{unavailable:'Unavailable'}},actions={hidden:true},open={hidden:true,href:'',dataset:{androidIntent:`intent://bookwell.aladdinpop.com/go/${slug}/#Intent;scheme=https;package=com.aladdinpop.bookwell;S.browser_fallback_url=x;end`}};
 const panel={dataset:{clinic:valid?slug:'private-invalid',language:'en',endpoint},querySelector:q=>q==='[data-clinic-status]'?label:q==='[data-clinic-actions]'?actions:open};
 vm.runInNewContext(source,{document:{querySelectorAll:()=>[panel]},location:{origin:'https://bookwell.aladdinpop.com'},navigator:{userAgent:android?'Android':'iPhone'},URL,AbortController,setTimeout:()=>1,clearTimeout:()=>{},fetch:async(url,options)=>{calls.push({url,options});return{ok:status===200,json:async()=>({slug,name})};}});
 await new Promise(resolve=>setImmediate(resolve));return{calls,label,actions,open};
}
test('same-origin public context retains hosting cookie without referrer; names use text, not HTML',async()=>{const r=await run({name:'<img src=x onerror=bad>'});assert.equal(r.actions.hidden,false);assert.equal(r.label.textContent,'<img src=x onerror=bad>');assert.equal(r.calls[0].options.credentials,'same-origin');assert.equal(r.calls[0].options.referrerPolicy,'no-referrer');assert.equal(r.calls[0].options.cache,'no-store');assert.equal(Object.hasOwn(r.calls[0].options,'headers'),false);});
test('withdrawn/unavailable clinic does not expose continuation controls',async()=>{const r=await run({status:404});assert.equal(r.actions.hidden,true);assert.equal(r.open.hidden,true);assert.equal(r.label.textContent,'Unavailable');});
test('invalid slugs and foreign proxy endpoints perform no requests',async()=>{for(const options of [{valid:false},{endpoint:'https://evil.invalid/context'}])assert.equal((await run(options)).calls.length,0);});
test('iPhone retains browser/PWA guidance without a native-download claim',async()=>{const r=await run({android:false});assert.equal(r.actions.hidden,false);assert.equal(r.open.hidden,true);});

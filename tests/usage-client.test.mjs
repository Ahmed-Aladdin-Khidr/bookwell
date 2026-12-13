import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';
import {randomUUID} from 'node:crypto';
const code=fs.readFileSync(new URL('../plugin/bookwell-usage/assets/usage.js',import.meta.url),'utf8');
function setup(options={}){
 const requests=[],events={},intervals=[];
 const ctx=vm.createContext({location:{origin:'https://booking.aladdinpop.com',pathname:'/app/',search:'?email=private@example.com'},navigator:{userAgent:'Synthetic browser',doNotTrack:options.dnt||'0',globalPrivacyControl:options.gpc===true,onLine:true},document:{cookie:options.cookie||'',documentElement:{lang:'en'},addEventListener:()=>{}},localStorage:{getItem:()=>null},innerWidth:390,matchMedia:()=>({matches:false}),crypto:{randomUUID},performance:{now:()=>100},URL,AbortController,setTimeout,clearTimeout,setInterval:f=>intervals.push(f),addEventListener:(name,f)=>events[name]=f,fetch:async(url,request)=>{requests.push({url,request});return{status:options.status||202};},bookwellUsageConfig:{endpoint:options.endpoint||'/wp-json/bookwell-usage/v1/events'}});ctx.window=ctx;vm.runInContext(code,ctx);return{ctx,requests,events,flush:()=>intervals[0]?.()};
}
test('usage payload contains only bounded categorical data, not URL or form content',async()=>{
 const {ctx,requests,events,flush}=setup();
 events['bookwell:usage']({detail:{event:'action_success',screen:'booking',outcome:'success',duration:120,email:'private@example.com'}});
 assert.equal(ctx.bookwellUsage('action_success','booking','success',150),true);
 assert.equal(ctx.bookwellUsage('action_success','private@example.com','success'),false);
 await flush();const payload=JSON.parse(requests[0].request.body);assert.equal(payload.events.length,2);
 assert.equal(JSON.stringify(payload).includes('private@example.com'),false);
 assert.equal(requests[0].request.credentials,'omit');assert.equal(requests[0].request.referrerPolicy,'no-referrer');
 assert.deepEqual(Object.keys(payload.events[0]).sort(),['id','session','event','screen','outcome','duration','platform','device','language','mode'].sort());
});
test('tracking opt-out, Do Not Track and external collectors prevent collection',async()=>{
 for(const options of [{dnt:'1'},{gpc:true},{cookie:`ap_tracking=0.${Date.now()+100000}`},{endpoint:'https://elsewhere.invalid/events'}]){const {ctx,requests,flush}=setup(options);assert.equal(ctx.bookwellUsage,undefined);await flush();assert.equal(requests.length,0);}
});
test('transient failures retry once with the same IDs, then stop',async()=>{
 const {requests,flush}=setup({status:503});await flush();await flush();await flush();assert.equal(requests.length,2);assert.equal(requests[0].request.body,requests[1].request.body);
});

test('one browser installation produces one event with both clients loaded',async()=>{
 const {ctx,requests,events,flush}=setup();
 ctx.navigator.serviceWorker={register:async()=>({update:async()=>{}})};
 ctx.isSecureContext=true;
 const listeners={};
 ctx.addEventListener=(name,fn)=>{(listeners[name] ||= []).push(fn);};
 ctx.dispatchEvent=event=>{for(const fn of listeners[event.type]||[])fn(event);if(events[event.type])events[event.type](event);};
 vm.runInContext(fs.readFileSync(new URL('../plugin/bookwell-pwa/assets/install.js',import.meta.url),'utf8'),ctx);
 ctx.dispatchEvent({type:'appinstalled'});
 await flush();
 assert.equal(JSON.parse(requests[0].request.body).events.filter(event=>event.event==='install').length,1);
});

test('mid-session opt-out discards queued events and prevents retry resurrection',async()=>{
 const {ctx,requests,flush}=setup({status:503});
 ctx.document.cookie=`ap_tracking=0.${Date.now()+100000}`;
 await flush();assert.equal(requests.length,0);
 assert.equal(ctx.bookwellUsage('action_success','booking','success',12),false);
 ctx.document.cookie='';
 assert.equal(ctx.bookwellUsage('action_success','booking','success',12),true);
 await flush();assert.equal(requests.length,1);
 assert.equal(JSON.parse(requests[0].request.body).events.length,1);
 ctx.navigator.globalPrivacyControl=true;
 await flush();assert.equal(requests.length,1);
});
test('storage changes withdraw pending collection immediately',async()=>{
 const {ctx,requests,events,flush}=setup();
 ctx.apTrackingDisabled=true;events.storage();await flush();assert.equal(requests.length,0);
});

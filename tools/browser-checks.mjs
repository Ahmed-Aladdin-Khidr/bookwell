import assert from 'node:assert/strict';
export async function verifyPages(page,base){
 const results=[];await page.setViewportSize({width:390,height:844});
 for(const path of ['/','/services/','/about/','/contact/','/book/']){
  const r=await page.goto(base+path+'?ap_notrack=1',{waitUntil:'load',timeout:25000});assert.equal(r.status(),200,path);
  assert.equal(await page.locator('meta[name="bookwell-runtime"]').getAttribute('content'),'hosted-wordpress');
  assert.equal(await page.locator('iframe[src*="playground"]').count(),0);
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),true,`Overflow: ${path}`);
  for(const href of await page.locator('link[rel=stylesheet][href]').evaluateAll(es=>es.map(e=>e.href))) { const css=await page.request.get(href);assert.equal(css.status(),200,'Stylesheet unavailable: '+href);assert.match(css.headers()['content-type'],/css/,'Stylesheet returned HTML'); }
  if(path==='/') { assert.equal(await page.locator('.bookwell-services').evaluate(e=>getComputedStyle(e).display),'grid','Service grid styles missing'); }
  results.push({path,status:r.status(),title:await page.title(),timing:await page.evaluate(()=>{const n=performance.getEntriesByType('navigation')[0];return {ttfb:n.responseStart,domContentLoaded:n.domContentLoadedEventEnd,load:n.loadEventEnd}})});
 }
 assert.match(await page.locator('body').innerText(),/No (?:booking )?emails sent/);
 // Local previews deliberately do not load the public-host-restricted analytics.
 if(new URL(base).hostname==='booking.aladdinpop.com')assert.equal(await page.evaluate(()=>window.apTrackingDisabled),true);
 return results;
}
export async function verifyBooking(page,base){
 await page.goto(base+'/book/?ap_notrack=1',{waitUntil:'load',timeout:25000});
 const config=await page.locator('.bookwell').evaluate(e=>({...e.dataset}));const request=page.request;
 const services=await (await request.get(base+'/wp-json/bookwell/v1/services')).json();assert.ok(services.length);
 let chosen;
 for(let n=1;n<14;n++){
  const date=new Date(Date.now()+n*86400000).toISOString().slice(0,10);
  const response=await request.get(base+'/wp-json/bookwell/v1/slots',{params:{service:services[0].id,date}});
  assert.match(response.headers()['cache-control'],/no-store/);
  const data=await response.json();if(data.slots.length){chosen={date,time:data.slots[0]};break;}
 }
 assert.ok(chosen,'No available fictional slot');
 const payload={service_id:services[0].id,...chosen,name:'Fictional test visitor',email:'fictional@example.com',phone:'000000',notes:'Synthetic test'};
 const headers={'X-WP-Nonce':config.nonce};
 const responses=await Promise.all([request.post(base+'/wp-json/bookwell/v1/bookings',{data:payload,headers}),request.post(base+'/wp-json/bookwell/v1/bookings',{data:payload,headers})]);
 const outcomes=responses.map(r=>r.status()).sort();
 const bodies=await Promise.all(responses.map(r=>r.json()));
 assert.deepEqual(outcomes,[201,409],JSON.stringify(bodies));
 const without=await request.post(base+'/wp-json/bookwell/v1/bookings',{data:payload});assert.equal(without.status(),401);
 return {outcomes,withoutNonce:without.status(),date:chosen.date};
}


export async function chooseOpenSlot(page){
 const days=page.locator('.bookwell-day');
 for(let n=1;n<await days.count();n++){
  const [response]=await Promise.all([page.waitForResponse(r=>r.url().includes('/bookwell/v1/slots?')&&r.request().method()==='GET'),days.nth(n).click()]);
  const data=await response.json();
  if(data.slots?.length){await page.locator('.bookwell-slot').first().waitFor({timeout:10000});await page.locator('.bookwell-slot').first().click();return;}
 }
 throw Error('No available fictional slot in the visible day picker');
}

export async function verifyBookingUI(page,base){
 await page.goto(base+'/book/?ap_notrack=1',{waitUntil:'load',timeout:25000});
 await chooseOpenSlot(page);
 await page.locator('.bookwell [name=name]').fill('Fictional visitor');
 await page.locator('.bookwell [name=email]').fill('fictional@example.com');
 await page.getByRole('button',{name:'Confirm booking',exact:true}).click();
 await page.locator('.bookwell-done').waitFor({timeout:10000});
 assert.match(await page.locator('.bookwell-done').innerText(),/No email was sent/);
 return {confirmed:true,noEmailClaim:true,calendarDownload:await page.locator('.bookwell-ics').getAttribute('download')};
}

import assert from 'node:assert/strict';
import fs from 'node:fs';
const {chooseOpenSlot}=await import('./browser-checks.mjs?v='+fs.statSync(new URL('./browser-checks.mjs',import.meta.url)).mtimeMs);
export async function verifyFeatures(page,base){
 const errors=[];page.on('pageerror',e=>errors.push(String(e)));
 const submissions=[];let contactFails=false;
 await page.route('https://contact.aladdinpop.com/**',async route=>{
  const request=route.request();const headers={'access-control-allow-origin':new URL(base).origin,'access-control-allow-methods':'POST, OPTIONS','access-control-allow-headers':'content-type'};
  if(request.method()==='OPTIONS')return route.fulfill({status:204,headers,body:''});
  submissions.push(request.postDataJSON());return route.fulfill({status:contactFails?503:200,headers,contentType:'application/json',body:JSON.stringify(contactFails?{error:'Test delivery failure'}:{ok:true,queued:false})});
 });
 await page.setViewportSize({width:390,height:844});await page.goto(base+'/contact/?ap_notrack=1',{waitUntil:'load'});
 assert.equal(await page.locator('.au-contact-panel').isVisible(),true);
 assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),true,'Mobile contact overflow');
 await page.evaluate(()=>{window.__contactEvents=[];window.track=(name,params)=>window.__contactEvents.push({name,params})});
 await page.locator('#aa-name').fill('Synthetic contact');await page.locator('#aa-email').fill('synthetic@example.com');await page.locator('#aa-message').fill('Synthetic project enquiry used only in a mocked browser check.');
 await page.getByRole('button',{name:'Send to Ahmed',exact:true}).click();await page.waitForFunction(()=>document.querySelector('.au-contact-status').textContent.includes('saved'));
 const contactEvents=await page.evaluate(()=>window.__contactEvents);assert.equal(contactEvents.filter(e=>e.name==='generate_lead').length,1);assert.ok(!JSON.stringify(contactEvents).includes('@'));
 assert.equal(submissions.length,1);assert.equal(submissions[0].site,'bookwell');
 await page.setViewportSize({width:1440,height:900});await page.goto(base+'/?ap_notrack=1',{waitUntil:'load'});
 assert.equal(await page.locator('#demo-answers').count(),1);
 const graphs=await page.locator('script[type="application/ld+json"]').allTextContents();const schema=graphs.map(t=>JSON.parse(t)).find(s=>s['@graph']);assert.ok(schema['@graph'].some(n=>n['@type']==='FAQPage'));assert.ok(schema['@graph'].some(n=>n['@type']==='SoftwareSourceCode'));
 const favicon=await page.locator('link[rel=icon][type="image/svg+xml"]').getAttribute('href');assert.equal((await page.request.get(favicon)).status(),200);
 const toggle=page.locator('.au-contact-toggle');const box=await toggle.boundingBox();assert.ok(box.height>=44);await toggle.click();assert.equal(await page.locator('.au-contact-panel').isVisible(),true);await page.keyboard.press('Escape');assert.equal(await page.locator('.au-contact-panel').isVisible(),false);assert.equal(await toggle.evaluate(e=>e===document.activeElement),true);
 await page.goto(base+'/book/?ap_notrack=1',{waitUntil:'load'});assert.equal(await page.locator('.au-contact-dock').evaluate(e=>getComputedStyle(e).position),'relative','Contact controls must not overlay booking forms');
 await page.evaluate(()=>{window.__testEvents=[];window.track=(name,params)=>window.__testEvents.push({name,params})});
 await chooseOpenSlot(page);await page.locator('.bookwell [name=name]').fill('Opt-in test visitor');await page.locator('.bookwell [name=email]').fill('optin@example.com');await page.locator('[name=contact_ahmed]').check();
 contactFails=true;await page.getByRole('button',{name:'Confirm booking',exact:true}).click();await page.locator('.bookwell-done').waitFor();await page.waitForFunction(()=>document.querySelector('.bookwell-enquiry-status')?.textContent.includes('could not confirm'));
 const events=await page.evaluate(()=>window.__testEvents);const booking=events.filter(e=>e.name==='demo_booking_completed');assert.equal(booking.length,1);assert.equal(booking[0].params.demo,true);assert.ok(!JSON.stringify(events).includes('@'));assert.equal(events.filter(e=>e.name==='generate_lead').length,0,'Unconfirmed enquiry must not count as a saved lead');
 const users=await page.request.get(base+'/wp-json/wp/v2/users');assert.notEqual(users.status(),200);const response=await page.request.get(base+'/?ap_notrack=1');assert.equal(response.headers()['x-content-type-options'],'nosniff');
 assert.equal(await page.locator('meta[name=generator]').count(),0);
 assert.deepEqual(errors,[]);
 return {contactMocked:true,contactUI:true,mobileOverflow:false,desktopCloseFocus:true,nonblockingBooking:true,demoAnalyticsOnce:true,noPIIInAnalytics:true,contactFailureDoesNotBlockBooking:true,seoSchema:true,favicon:true,sharedSecurityPlugin:true};
}

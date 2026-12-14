// Real WordPress gettext/wp.i18n integration, with synthetic intercepted enquiry delivery.
export async function verifyContactLocalization(page, base, options={}) {
 const requests=[];let fail=false;
 await page.route('https://contact.aladdinpop.com/**',async route=>{
  const request=route.request();
  if(request.method()==='OPTIONS')return route.fulfill({status:204,headers:{'access-control-allow-origin':'*','access-control-allow-methods':'POST,OPTIONS','access-control-allow-headers':'content-type'}});
  if(request.method()!=='POST'||request.url()!=='https://contact.aladdinpop.com/')throw Error('Unexpected contact destination');
  requests.push(request.postDataJSON());
  return route.fulfill({status:fail?503:200,headers:{'content-type':'application/json','access-control-allow-origin':'*'},body:JSON.stringify(fail?{error:'PRIVATE PROVIDER DETAIL'}:{ok:true,queued:true})});
 });
 const checks=[];
 try{for(const ar of [false,true])for(const width of [320,390,1440]){
  fail=false;await page.setViewportSize({width,height:900});
  await page.goto(base+(ar?'/ar/':'/')+'?ap_notrack=1',{waitUntil:'load'});
  const toggle=page.locator('.au-contact-toggle');
  if((await toggle.innerText()).trim()!==(ar?'تواصل مع أحمد · المزيد من المشاريع':'Contact Ahmed · More projects'))throw Error('Contact PHP label is not localized');
  await toggle.click();
  const form=page.locator('.au-contact-form'),status=page.locator('.au-contact-status');
  const name=form.getByLabel(ar?'الاسم':'Name',{exact:true}),email=form.getByLabel(ar?'البريد الإلكتروني':'Email',{exact:true}),message=form.getByLabel(ar?'مشروعك أو سؤالك':'Your project or question',{exact:true});
  await name.fill('Synthetic contact test');await email.fill('synthetic@example.invalid');await message.fill('Synthetic local enquiry: no email or real delivery.');
  const submit=form.getByRole('button',{name:ar?'أرسل إلى أحمد':'Send to Ahmed',exact:true});
  const before=requests.length;await submit.click();
  await status.filter({hasText:ar?'شكرًا، حُفظ استفسارك ليراجعه أحمد.':'Thanks—your enquiry is saved for Ahmed.'}).waitFor();
  if(requests.length!==before+1||await email.inputValue()!=='')throw Error('Saved delivery did not reset the form once');
  fail=true;await name.fill('Synthetic retry test');await email.fill('retry@example.invalid');await message.fill('Synthetic retained enquiry after a provider error.');await submit.click();
  await status.filter({hasText:ar?'تعذّر تأكيد استفسارك. حاول مجددًا أو تواصل مع أحمد مباشرةً.':'We could not confirm your enquiry. Please try again or contact Ahmed directly.'}).waitFor();
  if(await email.inputValue()!=='retry@example.invalid'||await submit.isDisabled()||(await status.innerText()).includes('PRIVATE PROVIDER DETAIL'))throw Error('Failure did not preserve the form with bounded localized feedback');
  const layout=await page.evaluate(()=>({overflow:document.documentElement.scrollWidth>innerWidth,viewport:innerWidth,scrollWidth:document.documentElement.scrollWidth,modal:!!document.querySelector('.au-contact-panel[aria-modal=true]'),minControl:Math.min(...[...document.querySelectorAll('.au-contact-panel input:not([type=hidden]),.au-contact-panel textarea,.au-contact-panel button')].filter(e=>e.getBoundingClientRect().height>0&&!e.closest('.au-contact-hp')).map(e=>e.getBoundingClientRect().height)),outliers:[...document.querySelectorAll('body *')].filter(e=>{const r=e.getBoundingClientRect();return r.height>0&&r.width>0&&(r.left < -1 || r.right > innerWidth+1)&&!e.closest('.au-contact-hp');}).slice(0,16).map(e=>{const r=e.getBoundingClientRect();return{tag:e.tagName,className:String(e.className).slice(0,120),left:r.left,right:r.right,width:r.width,position:getComputedStyle(e).position,minWidth:getComputedStyle(e).minWidth};})}));
  if(layout.overflow||layout.modal||layout.minControl<44)throw Error('Localized contact layout or touch target gate failed: '+JSON.stringify({language:ar?'ar':'en',width,...layout,controls:await page.locator('.au-contact-panel input:not([type=hidden]),.au-contact-panel textarea,.au-contact-panel button').evaluateAll(es=>es.filter(e=>e.getBoundingClientRect().height>0&&!e.closest('.au-contact-hp')).map(e=>({tag:e.tagName,type:e.getAttribute('type'),height:e.getBoundingClientRect().height,width:e.getBoundingClientRect().width})))}));
  if(options.screenshot&&ar&&width===390){await page.locator('#contact-aladdin').scrollIntoViewIfNeeded();await page.screenshot({path:options.screenshot,fullPage:true});}
  checks.push({language:ar?'ar':'en',width,...layout,syntheticDelivery:true,savedAndRetryFeedback:true});
 }
 return{checks,syntheticRequests:requests.length,realEnquiriesSent:0};
 }finally{await page.unroute('https://contact.aladdinpop.com/**');}
}

import assert from 'node:assert/strict';
export async function verifyContactPosition(page,base){
 const checks=[];
 for(const width of [390,1440])for(const path of ['/contact/','/book/','/']){
  await page.setViewportSize({width,height:900});
  const response=await page.goto(base+path+'?ap_notrack=1',{waitUntil:'load'});assert.equal(response.status(),200);
  const dock=page.locator('#contact-aladdin');assert.equal(await dock.count(),1);
  assert.equal(await dock.evaluate(e=>document.querySelector('main').contains(e)),true,'Contact belongs inside main');
  assert.equal(await dock.evaluate(e=>!!(e.compareDocumentPosition(document.querySelector('footer'))&Node.DOCUMENT_POSITION_FOLLOWING)),true,'Contact must precede footer');
  assert.equal(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1),true,'No horizontal overflow');
  if(width===390||path!=='/'){
   assert.equal(await dock.evaluate(e=>getComputedStyle(e).position),'relative');
   const toggle=dock.locator('.au-contact-toggle');
   if(await toggle.getAttribute('aria-expanded')==='false')await toggle.click();
   assert.equal(await dock.evaluate(e=>e.getBoundingClientRect().bottom<=document.querySelector('footer').getBoundingClientRect().top+1),true,'Expanded panel fits before footer');
   if(path==='/book/')assert.equal(await dock.evaluate(e=>e.getBoundingClientRect().top>=document.querySelector('.bookwell').getBoundingClientRect().bottom),true,'Contact must follow, not overlap booking form');
  }else assert.equal(await dock.evaluate(e=>getComputedStyle(e).position),'fixed');
  checks.push({width,path,insideMain:true,beforeFooter:true,noDuplicate:true});
 }
 return checks;
}

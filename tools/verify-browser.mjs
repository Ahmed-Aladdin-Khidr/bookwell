import fs from 'node:fs';
const {verifyPages,verifyBooking,verifyBookingUI}=await import('./browser-checks.mjs?v='+fs.statSync(new URL('./browser-checks.mjs',import.meta.url)).mtimeMs);
export default async(browser,c)=>{
 const page=await browser.contexts()[0].newPage();const result={base:c.base,at:new Date().toISOString(),pages:[],booking:null,errors:[]};
 page.on('pageerror',e=>result.errors.push(String(e)));
 try{
  result.pages=await verifyPages(page,c.base);result.booking=await verifyBooking(page,c.base);result.bookingUI=await verifyBookingUI(page,c.base);
  if(c.mobileScreenshot)await page.screenshot({path:c.mobileScreenshot,fullPage:true});
  await page.setViewportSize({width:1440,height:1000});await page.goto(c.base+'/?ap_notrack=1',{waitUntil:'load'});
  if(c.desktopScreenshot)await page.screenshot({path:c.desktopScreenshot,fullPage:true});
  result.ok=result.errors.length===0;return result;
 }catch(e){result.ok=false;result.error=String(e);result.overflow=await page.locator('body *').evaluateAll(es=>es.map(e=>({tag:e.tagName,cls:String(e.className),x:e.getBoundingClientRect().x,width:e.getBoundingClientRect().width})).filter(e=>e.width>0&&(e.x<0||e.x+e.width>innerWidth+1)).slice(0,20));if(c.mobileScreenshot)await page.screenshot({path:c.mobileScreenshot,fullPage:true});return result}
 finally{if(c.output)fs.writeFileSync(c.output,JSON.stringify(result,null,2));await page.close()}
};

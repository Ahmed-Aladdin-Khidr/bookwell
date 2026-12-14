import {test,expect} from '@playwright/test';
test.use({viewport:{width:412,height:823},deviceScaleFactor:1.75,isMobile:true,hasTouch:true});
test('cold mobile marketing typography does not move the page on a slow connection',async({page})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Explicit isolated marketing fixture required');
 const session=await page.context().newCDPSession(page);
 await session.send('Emulation.setCPUThrottlingRate',{rate:4});await session.send('Network.enable');
 await session.send('Network.emulateNetworkConditions',{offline:false,latency:150,downloadThroughput:184320,uploadThroughput:84375});
 await page.addInitScript(()=>{window.__marketingLayoutShifts=[];new PerformanceObserver(list=>{for(const entry of list.getEntries())if(!entry.hadRecentInput)window.__marketingLayoutShifts.push(entry.value);}).observe({type:'layout-shift',buffered:true});});
 await page.goto('/?ap_notrack=1',{waitUntil:'load'});await page.evaluate(()=>document.fonts.ready);await page.waitForTimeout(1000);
 expect(await page.evaluate(()=>window.__marketingLayoutShifts.reduce((sum,value)=>sum+value,0))).toBeLessThan(0.1);
 await expect(page.locator('.bw-hero h1')).toBeVisible();
 expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBe(true);
});

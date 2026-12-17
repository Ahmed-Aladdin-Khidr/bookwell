import {test,expect} from '@playwright/test';
test('platform public pages are bilingual, crawlable and usable at both screen sizes',async({page})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Explicit accepted platform migration required');test.setTimeout(90000);
 for(const path of ['/','/ar/','/privacy/','/ar/privacy/','/contact/','/ar/contact/'])for(const width of [390,1440]){
  await page.setViewportSize({width,height:900});const response=await page.goto(path,{waitUntil:'load'});expect(response.status()).toBe(200);
  await expect(page.locator('main h1')).toHaveCount(1);await expect(page.locator('meta[name=description]')).toHaveCount(1);await expect(page.locator('link[rel=canonical]')).toHaveCount(1);await expect(page.locator('meta[property="og:title"]')).toHaveCount(1);
  const open=page.locator('header .bw-header-open a');await expect(open).toBeVisible();await expect(open).toHaveAttribute('href','https://app.bookwell.aladdinpop.com'+(path.startsWith('/ar/')?'/ar/app/':'/app/'));const target=await open.boundingBox();expect(target.height).toBeGreaterThanOrEqual(44);
  await expect(page.locator('header a[href="'+(path.startsWith('/ar/')?'/ar/#workflow':'/#workflow')+'"]').first()).toHaveCount(1);
  expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBe(true);await expect(page.locator('html')).toHaveAttribute('lang',path.startsWith('/ar/')?'ar':'en-US');await expect(page.locator('.bookwell-demo-notice')).toHaveCount(0);
  const footer=page.locator('footer');await expect(footer.getByRole('link',{name:path.startsWith('/ar/')?'الخصوصية':'Privacy',exact:true})).toHaveCount(1);await expect(footer.getByRole('link',{name:path.startsWith('/ar/')?'افتح التطبيق':'Open app',exact:true})).toHaveCount(1);
  if(path.includes('/privacy/')){await expect(page.locator('main')).toContainText('Cloudflare D1');await expect(page.locator('main')).not.toContainText('MySQL');await expect(page.locator('main')).toContainText('Global Privacy Control');}
  const socialLinks=page.locator('#contact-aladdin .au-contact-links');await expect(socialLinks.locator('a[href="https://www.linkedin.com/in/ahmed-aladdin-3b52a81ab/"]')).toHaveCount(1);await expect(socialLinks.locator('a[href="https://www.facebook.com/bookwellclinicplatform/"]')).toHaveCount(1);
  const contact=page.locator('#contact-aladdin');await expect(contact).toHaveCount(1);expect(await contact.evaluate(e=>!!e.closest('main'))).toBe(true);
 }
 await page.goto('/');await expect(page.locator('.bw-landing a[href="https://app.bookwell.aladdinpop.com/app/"]')).toHaveCount(1);await expect(page.locator('.bw-landing a[href="https://app.bookwell.aladdinpop.com/app/manage/"]')).toHaveCount(1);await expect(page.locator('main')).toContainText('Start booking with AI');await expect(page.locator('main')).toContainText('not available in this release');await expect(page.locator('main')).not.toContainText('600+ reviews');await expect(page.locator('.bw-product-stage')).toHaveCount(1);await expect(page.locator('.bw-role-card')).toHaveCount(3);await expect(page.locator('.bw-faq-item')).toHaveCount(8);await expect(page.locator('head script[type="application/ld+json"]')).toHaveCount(1);
 await page.goto('/ar/');await expect(page.locator('.bw-landing a[href="https://app.bookwell.aladdinpop.com/ar/app/"]')).toHaveCount(1);await expect(page.locator('.bw-landing a[href="https://app.bookwell.aladdinpop.com/ar/app/manage/"]')).toHaveCount(1);await expect(page.locator('html')).toHaveAttribute('dir','rtl');await expect(page.locator('main')).toContainText('ابدأ الحجز مع المساعد');await expect(page.locator('main')).toContainText('غير متاح في هذا الإصدار');


});

test('old demo links lead to the platform and demo API rejects writes',async({page,request})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Explicit accepted platform migration required');
 await page.route('https://app.bookwell.aladdinpop.com/**',route=>route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><title>Independent app fixture</title>'}));
 for(const path of ['/home/','/about/','/services/','/book/']){
  await page.goto(path);
  expect(new URL(page.url()).pathname).toBe(path==='/book/'?'/app/':'/');
 }
 for(const method of ['get','post']){
  const response=await request[method]('/wp-json/bookwell/v1/bookings',{data:{}});
  expect(response.status()).toBe(410);
  expect((await response.json()).code).toBe('bookwell_demo_retired');
 }
 const sitemap=await request.get('/wp-sitemap-posts-page-1.xml');
 expect(sitemap.status()).toBe(200);
 expect(await sitemap.text()).not.toMatch(/<loc>[^<]*\/(?:home|about|services|book)\/<\/loc>/);
});

test('product landing uses wide desktop columns, usable tablet navigation and a real workflow anchor',async({page})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Explicit accepted platform migration required');
 test.setTimeout(90000);
 for(const path of ['/','/ar/'])for(const width of [320,390,820,1024,1440,1920]){
  await page.setViewportSize({width,height:1000});await page.goto(path,{waitUntil:'load'});
  const layout=await page.evaluate(()=>{
   const landing=document.querySelector('.bw-landing').getBoundingClientRect();const content=document.querySelector('.wp-block-post-content').getBoundingClientRect();const copy=document.querySelector('.bw-hero-copy').getBoundingClientRect();const h1=document.querySelector('.bw-hero h1');
   return {landing:landing.width,content:content.width,copy:copy.width,lines:h1.getBoundingClientRect().height/parseFloat(getComputedStyle(h1).lineHeight),scrollWidth:document.documentElement.scrollWidth,viewport:innerWidth,overflow:document.documentElement.scrollWidth>innerWidth+1,overflowing:[...document.querySelectorAll('body *')].map(el=>({el,r:el.getBoundingClientRect()})).filter(({el,r})=>r.width>1&&getComputedStyle(el).visibility!=='hidden'&&(r.right>innerWidth+1||r.left< -1)).slice(0,12).map(({el,r})=>({tag:el.tagName,cls:el.className,left:r.left,right:r.right}))};
  });
  expect(layout.overflow,`${path} ${width}px ${JSON.stringify(layout.overflowing)}`).toBe(false);await expect(page.locator('header .bw-header-open a')).toBeVisible();
  if(width>=1024){expect(layout.landing/layout.content).toBeGreaterThan(.93);expect(layout.copy).toBeGreaterThan(400);if(path==='/')expect(layout.lines).toBeLessThan(3.2);}
  if(width===820)await expect(page.locator('header .wp-block-navigation__responsive-container-open')).toBeVisible();
 }
 await page.setViewportSize({width:1440,height:1000});await page.goto('/');await page.locator('header a[href="/#workflow"]').click();
 await expect.poll(()=>page.evaluate(()=>scrollY)).toBeGreaterThan(300);
 await expect.poll(()=>page.locator('#workflow').evaluate(el=>Math.abs(el.getBoundingClientRect().top))).toBeLessThan(200);
});

test('hero actions fit the first laptop and mobile viewport and footer links to Bookwell Facebook',async({page})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Explicit accepted platform migration required');
 for(const path of ['/','/ar/'])for(const [width,height]of [[1440,632],[1280,620],[390,744],[320,640]]){
  await page.setViewportSize({width,height});await page.goto(path,{waitUntil:'load'});await page.evaluate(()=>document.fonts.ready);
  const actions=page.locator('.bw-hero .wp-block-buttons a');await expect(actions).toHaveCount(2);
  for(const action of await actions.all()){
   const box=await action.boundingBox();expect(box.y).toBeGreaterThanOrEqual(0);expect(box.y+box.height).toBeLessThanOrEqual(height);expect(box.height).toBeGreaterThanOrEqual(44);
  }
  const social=page.locator('footer a.bw-facebook-link');await expect(social).toHaveAttribute('href','https://www.facebook.com/bookwellclinicplatform/');
  expect((await social.boundingBox()).height).toBeGreaterThanOrEqual(44);
  expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBe(true);
 }
});

import {test,expect} from '@playwright/test';

test('real product screens load in both languages, fit phones and respect reduced motion',async({page},testInfo)=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Explicit isolated marketing setup required');
 test.setTimeout(90000);
 for(const path of ['/','/ar/'])for(const width of [320,390,1440]){
  await page.setViewportSize({width,height:1000});
  await page.emulateMedia({reducedMotion:'reduce'});
  await page.goto(path,{waitUntil:'load'});
  const header=page.locator('.bw-header-row');
  await expect(header).toBeVisible();
  for(const control of await header.locator('.bw-brand,.bw-header-open a,.wp-block-navigation__responsive-container-open').all()){
   if(!await control.isVisible())continue;
   const bounds=await control.boundingBox();expect(bounds.x).toBeGreaterThanOrEqual(0);expect(bounds.x+bounds.width).toBeLessThanOrEqual(width);
  }
  const hero=page.locator('.bw-product-stage');await expect(hero).toBeVisible();
  await expect(hero.locator('img')).toHaveCount(2);
  const tour=page.locator('#product-tour');await tour.scrollIntoViewIfNeeded();
  for(const image of await page.locator('.bw-product-stage img,#product-tour img').all()){
   await image.scrollIntoViewIfNeeded();
   await expect.poll(()=>image.evaluate(el=>el.complete&&el.naturalWidth>0)).toBe(true);
   expect((await image.getAttribute('alt')).length).toBeGreaterThan(12);
   expect(Number(await image.getAttribute('width'))).toBeGreaterThan(0);
   expect(Number(await image.getAttribute('height'))).toBeGreaterThan(0);
  }
  expect(await page.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1)).toBe(false);
  expect(await page.locator('.bw-desktop-frame').evaluate(el=>getComputedStyle(el).animationName)).toBe('none');
  const full=page.locator('.bw-shot-link');await full.focus();await expect(full).toBeFocused();
  const image=await page.request.get(await full.getAttribute('href'));expect(image.status()).toBe(200);expect(image.headers()['content-type']).toContain('image/webp');
  const entities=JSON.parse(await page.locator('script[type="application/ld+json"]').textContent());
  const app=entities['@graph'].find(node=>node['@type']==='SoftwareApplication');
  expect(app.author['@id']).toBe('https://aladdinpop.com/#person');expect(app.screenshot).toHaveLength(2);
  const og=await page.request.get(await page.locator('meta[property="og:image"]').getAttribute('content'));expect(og.status()).toBe(200);expect(og.headers()['content-type']).toContain('image/jpeg');
  await page.evaluate(()=>scrollTo(0,0));
  await page.screenshot({path:testInfo.outputPath(`product-showcase-${path==='/ar/'?'ar':'en'}-${width}.png`),fullPage:true});
 }
});

import {test,expect} from '@playwright/test';
test('regional guides preserve bilingual search identity, visible answers and mobile layout',async({page,request})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Explicit marketing setup required');
 for(const slug of ['egypt','saudi-arabia'])for(const language of ['en','ar']){
  const path=(language==='ar'?'/ar/':'/')+slug+'/';
  const response=await request.get(path);expect(response.status()).toBe(200);
  const html=await response.text();expect(html).toContain('og:description');expect(html).toContain('application/ld+json');
  await page.goto(path);const origin=new URL(page.url()).origin;
  await expect(page.locator('html')).toHaveAttribute('lang',language==='ar'?'ar':'en-US');
  if(language==='ar')await expect(page.locator('html')).toHaveAttribute('dir','rtl');
  await expect(page.locator('link[rel=canonical]')).toHaveAttribute('href',origin+path);
  await expect(page.locator('link[hreflang=en]')).toHaveAttribute('href',origin+'/'+slug+'/');
  await expect(page.locator('link[hreflang=ar]')).toHaveAttribute('href',origin+'/ar/'+slug+'/');
  await expect(page.locator('h1')).toHaveCount(1);
  expect(await page.title()).toContain(language==='ar'?'بوكوِل':'Bookwell');
  const graph=JSON.parse(await page.locator('script[type="application/ld+json"]').textContent())['@graph'];
  expect(graph.find(n=>n['@type']==='SoftwareApplication').alternateName).toBe('Bookwell by Ahmed Aladdin');
  expect(graph.find(n=>n['@type']==='WebPage').spatialCoverage.name).toBe(slug==='egypt'?'Egypt':'Saudi Arabia');
  const questions=await page.locator('.bw-faq-item summary').allTextContents();
  expect(graph.find(n=>n['@type']==='FAQPage').mainEntity.map(n=>n.name)).toEqual(questions);
  expect(graph.some(n=>['LocalBusiness','MedicalClinic','AggregateRating'].includes(n['@type']))).toBe(false);
  for(const width of [320,390,1440]){
   await page.setViewportSize({width,height:900});
   expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth+1)).toBe(true);
   const controls=await page.locator('.bw-region-nav a,.bw-faq-item summary').evaluateAll(nodes=>nodes.map(n=>n.getBoundingClientRect().height));
   expect(controls.every(height=>height>=44)).toBe(true);
  }
 }
 for(const path of ['/','/ar/']){
  await page.goto(path);await expect(page.locator('.bw-region-links')).toHaveCount(1);
  await expect(page.locator('.bw-region-links a')).toHaveCount(2);
 }
});

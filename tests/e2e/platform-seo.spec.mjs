import {test,expect} from '@playwright/test';
test('public metadata is page-specific with bilingual canonical pairs and visible answer data',async({page})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Explicit accepted platform migration required');
 const descriptions=[];
 for(const path of ['/','/ar/','/downloads/','/ar/downloads/','/privacy/','/ar/privacy/','/contact/']){
  // Repeat after download page setup to cover every public canonical pair.
  if(path.includes('downloads')&&process.env.BOOKWELL_DOWNLOADS!=='1')continue;
  await page.goto(path);const base=new URL(page.url()).origin;
  await expect(page.locator('link[rel=canonical]')).toHaveAttribute('href',base+path);
  const description=await page.locator('meta[name=description]').getAttribute('content');expect(description.length).toBeGreaterThan(50);descriptions.push(description);
  if(path!=='/contact/')await expect(page.locator('link[hreflang]')).toHaveCount(3);
  if(path==='/'||path==='/ar/'){
   const data=JSON.parse(await page.locator('script[type="application/ld+json"]').textContent());
   expect(data['@graph'].some(node=>node['@type']==='SoftwareApplication')).toBe(true);expect(data['@graph'].some(node=>node['@type']==='WebSite')).toBe(true);
   const product=data['@graph'].find(node=>node['@type']==='SoftwareApplication');
   expect(product.sameAs).toEqual(['https://www.facebook.com/bookwellclinicplatform/']);
   expect(product.author.sameAs).toContain('https://www.linkedin.com/in/ahmed-aladdin-3b52a81ab');
   expect(product.author.sameAs).not.toContain('https://www.facebook.com/bookwellclinicplatform/');
   const questions=await page.locator('.bw-faq-item summary').allTextContents();
   if(questions.length)expect(data['@graph'].find(node=>node['@type']==='FAQPage').mainEntity.map(node=>node.name)).toEqual(questions);
  }
 }
 expect(new Set(descriptions).size).toBe(descriptions.length);
});

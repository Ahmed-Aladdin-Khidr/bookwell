import {test,expect} from '@playwright/test';
test('WordPress app aliases are private, query-free redirects to the independent client',async({page,request})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Explicit isolated marketing fixture required');
 for(const [path,target] of [['/app/','/app/'],['/app/ar/','/ar/app/'],['/ar/app/notifications/','/ar/app/notifications/']]){
  const response=await request.get(path+'?email=synthetic%40example.invalid&token=synthetic',{maxRedirects:0});
  expect(response.status()).toBe(302);expect(response.headers().location).toBe('https://app.bookwell.aladdinpop.com'+target);
  expect(response.headers()['cache-control']).toContain('no-store');expect(response.headers()['x-robots-tag']).toContain('noindex');
 }
 const write=await request.post('/app/',{data:{synthetic:true},maxRedirects:0});expect(write.status()).toBe(405);expect(write.headers().allow).toBe('GET, HEAD');expect(write.headers().location).toBeUndefined();
 const head=await request.head('/app/',{maxRedirects:0});expect(head.status()).toBe(302);
 await page.route('https://app.bookwell.aladdinpop.com/**',route=>route.fulfill({status:200,contentType:'text/html',body:'<!doctype html><title>Independent app fixture</title>'}));
 await page.goto('/app/#book=synthetic-public-selection');expect(new URL(page.url()).origin).toBe('https://app.bookwell.aladdinpop.com');expect(new URL(page.url()).hash).toBe('#book=synthetic-public-selection');
});

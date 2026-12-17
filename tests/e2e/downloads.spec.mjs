import {test,expect} from '@playwright/test';
test('downloads offer the available platform routes without placeholder native iOS links',async({page})=>{
 test.skip(process.env.BOOKWELL_DOWNLOADS!=='1','Explicit download migration required');
 for(const path of ['/downloads/','/ar/downloads/'])for(const width of [390,1440]){
  await page.setViewportSize({width,height:900});expect((await page.goto(path,{waitUntil:'load'})).status()).toBe(200);await expect(page.locator('main h1')).toHaveCount(1);expect(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth)).toBe(true);await expect(page.locator('main')).toContainText('Safari');await expect(page.locator('main a[href$=".ipa"]')).toHaveCount(0);
  const apk=page.locator('[data-bookwell-download=android]');if(await apk.count())await expect(apk).toHaveAttribute('href',/^https:\/\/github\.com\/Ahmed-Aladdin-Khidr\/bookwell-app\/releases\/download\/app-[0-9.]+-[a-f0-9]{12}\/bookwell-android\.apk$/);
  const apps=page.locator('main .wp-element-button[href$="/app/"]');await expect(apps).toHaveCount(2);for(const app of await apps.all()){await expect(app).toBeVisible();const destination=new URL(await app.getAttribute('href'),page.url());expect(destination.origin).toBe('https://app.bookwell.aladdinpop.com');expect(destination.pathname).toBe(path.startsWith('/ar/')?'/ar/app/':'/app/');}await expect(page.locator('#iphone-install img')).toHaveCount(6);
 }
});

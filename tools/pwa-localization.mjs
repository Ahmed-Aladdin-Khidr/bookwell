// Isolated local QA only. Offline failures affect this context's own worker, never a user's.
export async function verifyPwaLocalization(page,base){
 const origin=new URL(base);if(!['127.0.0.1','localhost'].includes(origin.hostname))throw Error('Local WordPress fixture required');
 let worker;
 try{
  await page.goto(base+'/',{waitUntil:'load'});
  if(new URL(page.url()).origin!==origin.origin)throw Error('QA redirected to another origin; use its configured canonical origin');
  await page.waitForFunction(()=>navigator.serviceWorker?.controller,{},{timeout:15000});
  const manifests=await page.evaluate(async()=>({en:await(await fetch('/manifest.webmanifest')).json(),ar:await(await fetch('/ar/manifest.webmanifest')).json(),caches:await caches.keys()}));
  if(manifests.en.name!=='Bookwell'||manifests.en.lang!=='en-US'||manifests.en.start_url!=='/app/'||manifests.ar.name!=='بوكوِل'||manifests.ar.lang!=='ar'||manifests.ar.dir!=='rtl'||manifests.ar.start_url!=='/ar/app/'||manifests.caches.length)throw Error('Localized installation metadata or empty-cache boundary differs');
  worker=page.context().serviceWorkers().find(item=>item.url()===base+'/bookwell-sw.js');if(!worker)throw Error('Owned local service worker not found');
  await worker.evaluate(()=>{self.__fixtureFetch=fetch;self.fetch=()=>Promise.reject(Error('synthetic_offline'));});
  const checks=[];
  for(const ar of [false,true]){
   const response=await page.goto(base+(ar?'/ar/app/':'/app/')+'?private_fixture=DO_NOT_REFLECT',{waitUntil:'domcontentloaded'});
   await page.getByRole('heading',{name:ar?'اتصل بعيادتك':'Connect to your clinic',exact:true}).waitFor();
   const result=await page.evaluate(()=>({language:document.documentElement.lang,direction:getComputedStyle(document.documentElement).direction,text:document.body.innerText,cacheCount:null}));
   const retry=page.getByRole('link',{name:ar?'حاول مجددًا':'Try again',exact:true});
   if(response.status()!==503||response.headers()['cache-control']!=='no-store'||result.language!==(ar?'ar':'en-US')||result.direction!==(ar?'rtl':'ltr')||await retry.getAttribute('href')!==(ar?'/ar/app/':'/app/')||/DO_NOT_REFLECT|Bearer|patient_name/.test(result.text))throw Error('Offline document locale/privacy boundary differs');
   const cacheCount=await page.evaluate(async()=>(await caches.keys()).length);if(cacheCount)throw Error('Worker created a cache');
   checks.push({language:result.language,direction:result.direction,status:response.status(),privateDataCached:false,retryLocalized:true});
  }
  return{manifests:true,offline:checks,syntheticNetworkFailure:true};
 }finally{if(worker)await worker.evaluate(()=>{if(self.__fixtureFetch){self.fetch=self.__fixtureFetch;delete self.__fixtureFetch;}}).catch(()=>{});}
}

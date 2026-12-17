/* Public campaign context only. No account, prompt, private records or analytics. */
(() => {
 'use strict';
 for (const panel of document.querySelectorAll('[data-bookwell-clinic-context]')) {
  const slug=panel.dataset.clinic,status=panel.querySelector('[data-clinic-status]'),actions=panel.querySelector('[data-clinic-actions]');
  if(!/^clinic-[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/.test(slug||'')||!status||!actions)continue;
  const endpoint=new URL(panel.dataset.endpoint,location.origin);
  if(endpoint.origin!==location.origin)continue;
  endpoint.searchParams.set('clinic',slug);endpoint.searchParams.set('language',panel.dataset.language==='ar'?'ar':'en');
  const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),5000);
  fetch(endpoint.href,{cache:'no-store',credentials:'same-origin',referrerPolicy:'no-referrer',signal:controller.signal}).then(async response=>{
   if(!response.ok)throw Error('unavailable');
   const data=await response.json();if(data.slug!==slug||typeof data.name!=='string'||!data.name||data.name.length>200)throw Error('invalid_profile');
   status.textContent=data.name;actions.hidden=false;
   const open=panel.querySelector('[data-clinic-open-app]');
   if(open&&/Android/i.test(navigator.userAgent)){
    const prefix=panel.dataset.language==='ar'?'ar/':'';
    const fallback=new URL('/'+prefix+'downloads/','https://bookwell.aladdinpop.com');fallback.searchParams.set('clinic',slug);
    open.href='intent://bookwell.aladdinpop.com/'+prefix+'go/'+slug+'/#Intent;scheme=https;package=com.aladdinpop.bookwell;S.browser_fallback_url='+encodeURIComponent(fallback.href)+';end';
    open.hidden=false;
   }
  }).catch(()=>{status.textContent=status.dataset.unavailable;actions.hidden=true;}).finally(()=>clearTimeout(timer));
 }
})();

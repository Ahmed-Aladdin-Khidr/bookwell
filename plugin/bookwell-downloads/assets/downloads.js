/* Refresh public signed-release details after rendering; never reads account or form data. */
(()=>{'use strict';for(const container of document.querySelectorAll('[data-bookwell-android]')){
 const endpoint=new URL(container.dataset.endpoint,location.origin);if(endpoint.origin!==location.origin)continue;endpoint.searchParams.set('language',container.dataset.language==='ar'?'ar':'en');
 const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),7000);
 fetch(endpoint.href,{cache:'no-store',credentials:'same-origin',referrerPolicy:'no-referrer',signal:controller.signal}).then(response=>{if(!response.ok)throw Error('unavailable');return response.json();}).then(data=>{if(typeof data.html==='string'&&data.html.length<12000)container.innerHTML=data.html;}).catch(()=>{}).finally(()=>clearTimeout(timer));
}})();

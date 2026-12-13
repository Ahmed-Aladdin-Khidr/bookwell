/* First-party, bounded product events. No DOM recordings, input values or URLs. */
(function () {
 'use strict';
 if (window.__bookwellUsageLoaded) return;
 function allowed() {
  if (window.apTrackingDisabled || navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.globalPrivacyControl === true) return false;
  const pref = /(?:^|[?&])ap_notrack=([01])(?:&|$)/.exec(location.search || '');
  if (pref?.[1] === '1') return false;
  try {
   const cookie = document.cookie.match(/(?:^|;\s*)ap_tracking=([01]\.\d+)/);
   const preference = /^([01])\.(\d+)$/.exec((cookie && cookie[1]) || localStorage.getItem('ap_tracking') || '');
   return Boolean(pref) || !(preference?.[1] === '0' && Number(preference[2]) > Date.now());
  } catch (_) { return false; }
 }
 if (!allowed()) return;
 const cfg = window.bookwellUsageConfig || {};
 const endpoint = new URL(cfg.endpoint || '/wp-json/bookwell-usage/v1/events', location.origin);
 if (endpoint.origin !== location.origin) return;
 window.__bookwellUsageLoaded = true;
 const screens = new Set(['marketing','signin','signup','verification','recovery','profile','clinic_setup','staff_invite','clinic','booking','queue','appointment','video','downloads']);
 const events = new Set(['screen_view','action_attempt','action_success','action_failure','flow_abandon','load_complete','app_error','download','install','video_connection']);
 const outcomes = new Set(['none','success','cancelled','network','timeout','validation','permission','unavailable','conflict','verification_required','unknown']);
 let session;
 try { session=sessionStorage.getItem('bookwell_usage_session'); if(!/^[a-f0-9]{8}-[a-f0-9]{4}-4[a-f0-9]{3}-[89ab][a-f0-9]{3}-[a-f0-9]{12}$/.test(session||'')){session=crypto.randomUUID();sessionStorage.setItem('bookwell_usage_session',session);} } catch (_) {session=crypto.randomUUID();}
 const queue = []; const attempts = new Map();
 let busy = false, activeRequest = null;
 function withdraw() {
  queue.length = 0; attempts.clear(); session = '';
  try { sessionStorage.removeItem('bookwell_usage_session'); } catch (_) {}
  activeRequest?.abort();
 }
 const context = {
  platform: window.BookwellNative ? (/Android/i.test(navigator.userAgent) ? 'android' : 'ios') : 'web',
  device: innerWidth < 768 ? 'mobile' : innerWidth < 1100 ? 'tablet' : 'desktop',
  language: cfg.language === 'ar' || document.documentElement.lang === 'ar' ? 'ar' : 'en',
  mode: window.BookwellNative ? 'native' : matchMedia('(display-mode: standalone)').matches ? 'pwa' : 'browser'
 };
 function track(event, screen, outcome = 'none', duration = 0) {
  if (!allowed()) { withdraw(); return false; }
  if (!session) { session=crypto.randomUUID(); try { sessionStorage.setItem('bookwell_usage_session',session); } catch (_) {} }
  if (!events.has(event) || !screens.has(screen) || !outcomes.has(outcome) || !Number.isFinite(duration)) return false;
  if (queue.length >= 60) return false;
  queue.push({id:crypto.randomUUID(),session,event,screen,outcome,duration:Math.min(300000,Math.max(0,Math.round(duration))),...context});
  return true;
 }
 async function flush() {
  if (!allowed()) { withdraw(); return; }
  if (busy || !queue.length) return;
  if (navigator.onLine === false) return;
  busy = true; const batch = queue.splice(0,20);
  const controller=new AbortController(); activeRequest=controller; const timer=setTimeout(()=>controller.abort(),5000);
  const retry=()=>{if(!allowed()){withdraw();return;}for(const record of batch){const count=attempts.get(record.id)||0;if(count<1&&queue.length<60){attempts.set(record.id,count+1);queue.push(record);}else attempts.delete(record.id);}};
  try {
   const response = await fetch(endpoint.href,{method:'POST',signal:controller.signal,credentials:'omit',cache:'no-store',referrerPolicy:'no-referrer',keepalive:true,headers:{'Content-Type':'application/json'},body:JSON.stringify({events:batch})});
   // Retry only transient failures, preserving IDs to prevent double-counting.
   if (response.status >= 500) retry(); else for(const record of batch) attempts.delete(record.id);
  } catch (_) { retry(); }
  finally {clearTimeout(timer);if(activeRequest===controller)activeRequest=null;busy=false;}
 }
 addEventListener('storage',()=>{if(!allowed())withdraw();});
 window.bookwellUsage = track;
 addEventListener('bookwell:usage', e => {
  const data=e.detail;
  if (!data || Object.keys(data).some(k=>!['event','screen','outcome','duration'].includes(k))) return;
  track(data.event,data.screen,data.outcome,data.duration);
 });
 const initial = /^\/(?:ar\/)?app\/?$/.test(location.pathname) ? 'signin' : /\/downloads\/?$/.test(location.pathname) ? 'downloads' : 'marketing';
 track('screen_view',initial);
 addEventListener('load',()=>track('load_complete',initial,'success',performance.now()),{once:true});
 addEventListener('error',()=>track('app_error',initial,'unknown'));
 addEventListener('unhandledrejection',()=>track('app_error',initial,'unknown'));
 addEventListener('appinstalled',()=>track('install','downloads','success'));
 document.addEventListener('click',event=>{
  const target=event.target.closest('[data-bookwell-download]');
  if(target)track('download','downloads','success');
 });
 addEventListener('visibilitychange',()=>{if(document.hidden)flush();});
 addEventListener('pagehide',flush);
 setInterval(flush,5000);
})();

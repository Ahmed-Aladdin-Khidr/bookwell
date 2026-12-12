/* Network-only clinic app. Never cache identities, HTML, API responses or media. */
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
self.addEventListener('fetch',event=>{
 const url=new URL(event.request.url);
 if(event.request.method!=='GET'||event.request.mode!=='navigate'||url.origin!==self.location.origin||!['/app/','/app','/ar/app/','/ar/app'].includes(url.pathname))return;
 event.respondWith(fetch(event.request).catch(()=>new Response('<!doctype html><html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><meta name="robots" content="noindex"><title>Bookwell — Offline</title><body><main><h1>Connect to your clinic</h1><p>You are offline. Reconnect and reload to use Bookwell. Clinic records are not stored offline.</p><p lang="ar" dir="rtl">أنت غير متصل. أعد الاتصال وحمّل الصفحة لاستخدام بوكوِل. لا تُحفظ بيانات العيادة دون اتصال.</p><a href="/app/">Try again · حاول مجددًا</a></main></body></html>',{status:503,headers:{'Content-Type':'text/html; charset=UTF-8','Cache-Control':'no-store','Content-Security-Policy':"default-src 'none'; base-uri 'none'; frame-ancestors 'none'"}})));
});

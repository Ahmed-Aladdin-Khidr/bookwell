/* Network-only clinic app. Never cache identities, HTML, API responses or media. */
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',event=>event.waitUntil(self.clients.claim()));
self.addEventListener('fetch',event=>{
 const url=new URL(event.request.url);
 if(event.request.method!=='GET'||event.request.mode!=='navigate'||url.origin!==self.location.origin||!['/app/','/app','/ar/app/','/ar/app'].includes(url.pathname))return;
 event.respondWith(fetch(event.request).catch(()=>new Response(bookwellOfflinePages[url.pathname.startsWith('/ar/')?'ar':'en'],{status:503,headers:{'Content-Type':'text/html; charset=UTF-8','Cache-Control':'no-store','Content-Security-Policy':"default-src 'none'; base-uri 'none'; frame-ancestors 'none'"}})));
});

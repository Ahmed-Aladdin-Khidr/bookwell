/* Installation only. No account data, tokens, forms or API responses enter storage. */
(()=>{'use strict';if(!('serviceWorker' in navigator)||!window.isSecureContext)return;window.addEventListener('load',()=>navigator.serviceWorker.register('/bookwell-sw.js',{scope:'/',updateViaCache:'none'}).then(reg=>reg.update()).catch(()=>{}));})();

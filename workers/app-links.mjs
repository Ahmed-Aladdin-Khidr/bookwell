// Exact public protocol route only. WordPress continues to serve marketing pages.
import associations from './assetlinks.json' with {type:'json'};
const body=JSON.stringify(associations)+'\n';
export default {fetch(request){
 const url=new URL(request.url);
 if(url.hostname!=='bookwell.aladdinpop.com'||url.pathname!=='/.well-known/assetlinks.json')return new Response(null,{status:404});
 if(!['GET','HEAD'].includes(request.method))return new Response(null,{status:405,headers:{allow:'GET, HEAD'}});
 return new Response(request.method==='HEAD'?null:body,{headers:{'content-type':'application/json; charset=utf-8','cache-control':'public, max-age=300','x-content-type-options':'nosniff'}});
}};

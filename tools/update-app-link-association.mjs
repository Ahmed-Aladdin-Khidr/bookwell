import fs from 'node:fs';
const php=fs.readFileSync(new URL('../plugin/bookwell-downloads/class-release.php',import.meta.url),'utf8');
const fingerprint=/const CERTIFICATE\s*=\s*'([a-f0-9]{64})'/.exec(php)?.[1];
if(!fingerprint)throw Error('canonical_release_certificate_required');
const value=[{relation:['delegate_permission/common.handle_all_urls'],target:{namespace:'android_app',package_name:'com.aladdinpop.bookwell',sha256_cert_fingerprints:[fingerprint.toUpperCase().match(/../g).join(':')]}}];
fs.writeFileSync(new URL('../workers/assetlinks.json',import.meta.url),JSON.stringify(value,null,2)+'\n');

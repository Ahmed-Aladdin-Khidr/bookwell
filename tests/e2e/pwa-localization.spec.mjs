import {test} from '@playwright/test';
import {verifyPwaLocalization} from '../../tools/pwa-localization.mjs';
test('local PWA manifests and network-only offline pages use standard locale catalogs',async({page})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Local platform fixture required');
 test.setTimeout(60000);
 await verifyPwaLocalization(page,process.env.BOOKWELL_BASE_URL||'http://127.0.0.1:9430');
});

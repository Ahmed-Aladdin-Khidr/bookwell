import {test} from '@playwright/test';
import {verifyContactLocalization} from '../../tools/contact-localization.mjs';
test('contact PHP and script catalogs localize saved/retry feedback on narrow and desktop screens',async({page})=>{
 test.skip(process.env.BOOKWELL_PLATFORM!=='1','Platform localization fixture required');
 test.setTimeout(120000);
 await verifyContactLocalization(page,process.env.BOOKWELL_BASE_URL||'http://127.0.0.1:9430');
});

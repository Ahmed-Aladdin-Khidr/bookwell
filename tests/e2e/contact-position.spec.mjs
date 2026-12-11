import {test} from '@playwright/test';
import {verifyContactPosition} from '../../tools/contact-position.mjs';
test('contact stays inside main and before the footer on mobile and desktop',async({page})=>{
 test.setTimeout(60000);await verifyContactPosition(page,process.env.BOOKWELL_BASE_URL||'http://127.0.0.1:9430');
});

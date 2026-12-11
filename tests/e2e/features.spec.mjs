import {test} from '@playwright/test';
import {verifyFeatures} from '../../tools/feature-checks.mjs';
test('shared contact, SEO, hardening and non-PII demo events',async({page})=>{test.setTimeout(60000);await verifyFeatures(page,process.env.BOOKWELL_BASE_URL||'http://127.0.0.1:9430')});

import {test} from '@playwright/test';
import {verifyPages,verifyBooking,verifyBookingUI} from '../../tools/browser-checks.mjs';
const base=process.env.BOOKWELL_BASE_URL||'http://127.0.0.1:9430';
test('hosted pages render content and fit mobile',async({page})=>{await verifyPages(page,base)});
test('concurrent booking has one winner and rejects missing nonce',async({page})=>{await verifyBooking(page,base)});
test('visible booking form confirms without claiming an email was sent',async({page})=>{await verifyBookingUI(page,base)});

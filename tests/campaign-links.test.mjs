import test from 'node:test';
import assert from 'node:assert/strict';
import vm from 'node:vm';
import fs from 'node:fs';
const source = fs.readFileSync(new URL('../plugin/bookwell-marketing/content/campaign-links.js', import.meta.url), 'utf8');
const campaign = '?utm_source=linkedin&utm_medium=social&utm_campaign=bookwell_mvp_launch';
function run(hrefs, search = campaign, overrides = {}) {
 const links = hrefs.map(href => ({ href, getAttribute() { return this.href; }, setAttribute(_, value) { this.href = value; } }));
 const location = new URL('https://booking.aladdinpop.com/' + search);
 vm.runInNewContext(source, { URL, URLSearchParams, Date, location, window: {}, navigator: {}, localStorage: { getItem() { return null; } }, document: { cookie: '', querySelectorAll() { return links; } }, ...overrides });
 return links.map(link => link.href);
}
test('carries only approved labels to local and separate app entries', () => {
 const output = run(['/app/', 'https://app.booking.aladdinpop.com/ar/app/'], campaign + '&email=private@example.test&gclid=private');
 for (const href of output) {
  const url = new URL(href);
  assert.equal(url.search, campaign);
  assert.equal(url.searchParams.size, 3);
 }
});
test('leaves private, stateful, insecure and unrelated links untouched', () => {
 const links = ['/app/?invitation=private', '/app/#private', '/app/profile/', 'https://evil.test/app/', 'https://app.booking.aladdinpop.com.evil.test/app/', 'https://name@app.booking.aladdinpop.com/app/', 'https://app.booking.aladdinpop.com:444/app/', 'http://booking.aladdinpop.com/app/', '/downloads/'];
 assert.deepEqual(run(links), links);
});
test('rejects duplicate, unknown, unsupported and oversized campaigns', () => {
 for (const query of [campaign + '&utm_campaign=bookwell_notifications', campaign.replace('linkedin', 'other'), campaign.replace('bookwell_mvp_launch', 'unknown'), '?utm_campaign=bookwell_mvp_launch', campaign + '&x=' + 'a'.repeat(4096)]) assert.deepEqual(run(['/app/'], query), ['/app/']);
});
test('respects privacy signals and unavailable preference storage', () => {
 for (const overrides of [{ navigator: { globalPrivacyControl: true } }, { navigator: { doNotTrack: '1' } }, { window: { apTrackingDisabled: true } }, { localStorage: { getItem() { return '0.' + (Date.now() + 60000); } } }, { localStorage: { getItem() { throw new Error('unavailable'); } } }]) assert.deepEqual(run(['/app/'], campaign, overrides), ['/app/']);
 assert.deepEqual(run(['/app/'], campaign + '&ap_notrack=1'), ['/app/']);
});
test('does not alter the app itself', () => {
 for (const path of ['/app', '/app/', '/app/profile/', '/ar/app/', '/ar/app/appointments/private/']) assert.deepEqual(run(['/app/'], campaign, { location: new URL('https://booking.aladdinpop.com' + path + campaign) }), ['/app/']);
});

test('new marketing domain carries bounded campaign labels to current EN/AR app links', () => {
 const links=['https://app.bookwell.aladdinpop.com/app/','https://app.bookwell.aladdinpop.com/ar/app/'];
 const location=new URL('https://bookwell.aladdinpop.com/'+campaign+'&email=private@example.invalid');
 const output=run(links, campaign, {location});
 for(const href of output){const url=new URL(href);assert.equal(url.origin,'https://app.bookwell.aladdinpop.com');assert.equal(url.search,campaign);assert.equal(url.searchParams.size,3);}
 for(const privacy of [{navigator:{doNotTrack:'1'}},{navigator:{globalPrivacyControl:true}},{window:{apTrackingDisabled:true}}])assert.deepEqual(run(links,campaign,{location,...privacy}),links);
 const unsafe=['https://app.bookwell.aladdinpop.com.evil.invalid/app/','https://user@app.bookwell.aladdinpop.com/app/','https://app.bookwell.aladdinpop.com/app/?invitation=private'];
 assert.deepEqual(run(unsafe,campaign,{location}),unsafe);
});

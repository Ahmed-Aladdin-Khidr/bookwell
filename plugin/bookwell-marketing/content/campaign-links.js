/* Carry only approved campaign labels into app entry links. No storage or requests. */
(function () {
 'use strict';
 const entries = new Set(['/app/', '/ar/app/']);
 const campaigns = new Set(['bookwell_mvp_launch', 'bookwell_scheduled_video', 'bookwell_notifications', 'bookwell_calendly', 'bookwell_on_demand']);
 if (/^\/(?:ar\/)?app(?:\/|$)/.test(location.pathname) || location.search.length > 4096) return;
 const params = new URLSearchParams(location.search);
 if (window.apTrackingDisabled || navigator.doNotTrack === '1' || window.doNotTrack === '1' || navigator.globalPrivacyControl === true || params.getAll('ap_notrack').includes('1')) return;
 try {
  const cookie = document.cookie.match(/(?:^|;\s*)ap_tracking=([01]\.\d+)/);
  const preference = /^([01])\.(\d+)$/.exec((cookie && cookie[1]) || localStorage.getItem('ap_tracking') || '');
  if (preference?.[1] === '0' && Number(preference[2]) > Date.now()) return;
 } catch (_) { return; }
 const keys = ['utm_source', 'utm_medium', 'utm_campaign'];
 if (keys.some(key => params.getAll(key).length !== 1) || params.get('utm_source') !== 'linkedin' || params.get('utm_medium') !== 'social' || !campaigns.has(params.get('utm_campaign'))) return;
 const approved = new URLSearchParams();
 keys.forEach(key => approved.set(key, params.get(key)));
 document.querySelectorAll('a[href]').forEach(link => {
  let target;
  try { target = new URL(link.getAttribute('href'), location.href); } catch (_) { return; }
  if (target.protocol !== 'https:' || target.username || target.password || target.port || target.search || target.hash || !entries.has(target.pathname)) return;
  if (target.origin !== location.origin && target.origin !== 'https://app.booking.aladdinpop.com' && target.origin !== 'https://app.bookwell.aladdinpop.com') return;
  target.search = approved.toString();
  link.setAttribute('href', target.href);
 });
}());

# Independent app aliases

Both hosted artifacts include a small must-use redirect plugin, independent of the legacy clinic runtime and marketing activation flag. On the two explicitly owned WordPress hosts, GET/HEAD app aliases redirect to app.bookwell.aladdinpop.com with English/Arabic paths and private no-store/noindex headers. Query values are discarded. Browser fragments remain client-side and survive the redirect; they are never available to PHP. Unsupported writes return405 and are not forwarded.

Public marketing/studio pages, wp-admin, wp-json, the React host, API host and foreign hosts are excluded. The isolated9430 fixture requires its explicit QA constant. No legacy app.js/app.css implementation is served as a substitute for React. Pure-policy tests and real WordPress redirect/header/fragment tests cover this boundary.

# Public marketing crawler compatibility

The origin-header policy now covers only booking.aladdinpop.com and bookwell.aladdinpop.com, preserving the existing public path, private query/cookie and GET/HEAD restrictions. Exact English/Arabic OG image paths are included so uncached link previews can fetch the image. React/API subdomains and private WordPress routes remain excluded. The original User-Agent is preserved; this grants no authenticated access and changes no firewall or zone SSL setting.

OAI-SearchBot is the OpenAI search crawler; ChatGPT-User handles user-initiated fetches. Google-Extended is a robots control token, not an HTTP User-Agent. This discovery change does not add training permissions or change existing Google-Extended/GPTBot policy. WordPress public discovery groups retain private-route exclusions and never override its noindex/Disallow-all hold. Crawler access creates eligibility, not guaranteed indexing, rankings or recommendations.

Sources checked14Dec2026: https://developers.openai.com/api/docs/bots and https://developers.google.com/crawling/docs/crawlers-fetchers/google-common-crawlers . Apply the exact reviewed Cloudflare rule only after current-rule backup/readback, preserving other rules. Validate actual unauthenticated document/image fetches after publication; Search Console and Bing submission remain separate steps.

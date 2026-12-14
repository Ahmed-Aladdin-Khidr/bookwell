# Hero spacing and Facebook link — 14 December 2026

Prepared from origin/main 90506bb on fix/hero-first-viewport. Ahmed approved commit, push and release on14December2026; publication follows required CI checks.

The desktop hero centered its copy against tall device art, with 70px top padding and an inherited WordPress block gap. At 1440×632, copy started at189.7px and buttons ended at655.5px, below the first viewport. The candidate top-aligns both columns, removes their inherited start margins, uses24px desktop/20px mobile top padding, and caps the headline at60px (56px on short desktops). No clipping, fixed hero height or hidden content.

Added the user-provided official product Facebook URL to the footer beside Privacy/Open app, keeping the existing developer LinkedIn attribution separate. Facebook is a brand label like the existing LinkedIn label; no custom language switching. Link has a44px minimum touch height. Existing owned-page verification and Market source: projects/bookwell-facebook-2026-12-14/RESULTS.md and market-finding.json in the career repository; no new company identity assumed.

Evidence: career repo private/bookwell-hosting/hero-spacing-20261214/{before,after}.json and screenshots. English/Arabic nine viewport sizes each:1440×632,1440×700,1280×620,1366×650,1024×768,820×900,390×744,375×667,320×640. Both CTAs fit and no horizontal overflow. At1440×632 English buttons now end431.8px, with copy starting86px. PHP footer syntax and git diff whitespace pass.

Performance conditions: real public navigation in the existing Chrome queue, unthrottled viewport emulation, uncontrolled cache; mobile and desktop measured independently in JSON. Candidate CSS injected only after load, so navigation timings do not prove candidate loading-performance gains. Full mobile and desktop Lighthouse release gates and deployed WordPress footer rendering remain required before publication. No extra resources or JavaScript added to the site.

Approved for a focused PR and publication after required CI checks. No original social post, Facebook edit or app feature included.

CI caught an Arabic320×640 fallback-font layout at661.1px CTA bottom (Chrome preview on Mac had619.1px). Preserved the failing evidence; capped the narrowest-phone headline at36px and lead at17px, with18px button top margin. The first-viewport assertion remains unchanged. Required full CI reruns before release.

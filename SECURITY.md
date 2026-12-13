# Release security checks

Hosted WordPress deployment waits for both PHP builds, isolated hosted browser/mobile+desktop performance checks, full-history secret scanning, JavaScript/Python CodeQL and dependency audits. Required status checks are enforced separately on protected main. PHP is covered by PHP8.1/8.3 syntax, WordPress Coding Standards and PHPUnit; CodeQL does not cover PHP. These gates are bounded checks, not a security certification.

Gitleaks8.30.1 is fetched from an allowlisted release URL and verified against a pinned platform SHA256 before extraction. Reports contain metadata only and the temporary directory is removed. Exact historical fingerprints classify three already-reviewed public Firebase client identifiers plus ten CocoaPods SPEC CHECKSUMS across pre/post mobile split paths. New findings remain blocking. Public Firebase identifier application/API restriction review remains a separate open launch gate; no GitHub key alerts are resolved by this ignore file.

The deployed php-jwt submodule matches firebase/php-jwt7.3.0 in Composer's audited lock by exact commit and clean source check. No runtime dependency source changed. Composer audits all locked production/development packages; npm audit blocks high/critical issues in browser test tooling. Pin mismatch fails before deployment. No advisory bypasses are configured.

Local evidence for this change: clean WPCS;37PHPUnit tests/150assertions;6Python tests;5SARIF policy tests; hosted artifact164files; Composer/npm audits with no known advisories. Initial full-history classification13findings retained privately; final clean rescan and hosted CI evidence are recorded separately. Public US crawler/performance checks and final migration/rollback remain release acceptance requirements.

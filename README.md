# WP Security Audit Toolkit

Free, open-source, local, read-only security configuration review for authorized WordPress administrators. Version 0.1.0 is an early development preview, not a production security product.

## Purpose

Understand selected WordPress security and maintenance settings without automated remediation, external scanning, telemetry, credential collection or an AI API. Findings describe observed configuration, not confirmed vulnerabilities or assurance that a website is safe.

## Current checks

| Check | Scope |
| --- | --- |
| Admin HTTPS policy | Configured policy, not TLS testing |
| Public registration | Single-site setting; intentional registration is informational |
| Default registration role | Subscriber baseline; custom roles require review of capabilities |
| Automatic updater policy | Configuration constant, not actual update behavior |
| File modification policy | Configuration and maintenance ownership |

Statuses: PASS means the specific observed baseline is met; REVIEW means human review is recommended; INFO is contextual; UNKNOWN means insufficient evidence. Multisite registration findings remain unknown. No combined security score.

## Installation (development preview)

On an authorized disposable WordPress installation, place the `wp-security-audit-toolkit` directory in `wp-content/plugins/`, activate the plugin and open **Tools → Security Audit Toolkit** as an administrator. Target WordPress 6.3+ and PHP 8.0+; these are intended requirements, not a tested compatibility matrix. Do not deploy on a production site until real-platform testing and review are complete.

## Development tests

Run from the repository root:

```sh
php -l wp-security-audit-toolkit.php
php -l security-checks.php
php -l tests/security-checks.php
php -l tests/admin-preview.php
php tests/security-checks.php
php tests/admin-preview.php
```

See [TEST-RESULTS.md](TEST-RESULTS.md). The isolated admin tests use WordPress API stubs; they are not a real WordPress or browser security test. The application is not a vulnerability scanner, malware detector, penetration testing tool, firewall or automated repair utility. No remote-target scanning or exploitation functionality is included.

## Roadmap

1. Validate real WordPress installation, administrator and subscriber behavior, multisite, accessibility and no application writes.
2. Add narrowly scoped local maintenance observations and an evidence-based report, preserving privacy and unknown states.
3. Evaluate administrator-directed integrity checks using trusted official mechanisms; validate correctness and performance before any addition.
4. Consider official vulnerability advisory integrations only after verifying licensing, privacy and user consent; keep external services optional. No offensive features.

Every phase requires tested behavior, documented limitations and a reviewable release. See [SECURITY.md](SECURITY.md) for disclosure guidance.

License: GPL-2.0-or-later. AI-assisted development; review and real-platform validation remain essential.

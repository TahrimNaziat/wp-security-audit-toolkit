# Local verification — development preview

PHP CLI results from the build session. No real WordPress installation or production system tested.

```text
PHP 8.4.24 (cli) (built: Jul 31 2026 05:11:11) (NTS)
No syntax errors detected in wp-security-audit-toolkit.php
No syntax errors detected in security-checks.php
No syntax errors detected in tests/security-checks.php
No syntax errors detected in tests/admin-preview.php
PASS: missing evidence is unknown
PASS: intended local policies
PASS: review risky policy observations
PASS: subscriber baseline
PASS: custom role needs review, not assumed vulnerable
PASS: missing default role
PASS: registration disabled: role finding not applicable
PASS: malformed observations not passed
PASS: enabled option normalization
PASS: disabled option normalization
PASS: unsupported option values remain unknown
PASS: disabled modifications require maintenance process
PASS: raw input values not emitted
PASS: menu capability and callback
PASS: denied before collecting observations
PASS: security table shows five checks
PASS: single-site role observation
PASS: multisite registration not inferred
PASS: dynamic table output escaped
```

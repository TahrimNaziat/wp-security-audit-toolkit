# Disposable WordPress acceptance checklist

This is a test plan for the 0.1.0 development preview, not a record of passed tests. Use only a newly created, isolated WordPress installation you are authorized to administer. Do not use production, customer data, credentials from other sites, or external targets.

## Prerequisites

- Record the exact candidate commit, actual WordPress and PHP versions, single-site or multisite mode, and date.
- Prepare a disposable local installation with a synthetic administrator and subscriber. Keep it inaccessible to the public, use synthetic content and settings, and disable or isolate outbound connections during observations.
- Copy the exact candidate plugin files to `wp-content/plugins/wp-security-audit-toolkit/`. Keep a disposable baseline snapshot or recreate the instance between cases. Never import a real site database.
- Prepare a separate disposable multisite instance for multisite observations. No real network sites are required.
- Run the four PHP lint checks and both synthetic test scripts documented in README.md; record exit status. These do not substitute for real WordPress acceptance.

## Acceptance cases

| Case | Procedure | Expected result |
| --- | --- | --- |
| Install and activate | As the synthetic administrator, activate the plugin through Plugins and open Tools → Security Audit Toolkit. | Activation succeeds without plugin errors; five configuration rows are visible, with status and contextual recommendation. No combined security score. |
| Configuration observations | On the disposable single-site instance, use normal WordPress settings and controlled test configuration for registration, default role, HTTPS policy and maintenance constants. Open the toolkit after each change. | The report reflects the documented configuration semantics and does not claim actual TLS/update behavior. Registration disabled makes the default role informational; enabled registration with subscriber role is a narrow baseline, and other roles require review. |
| Ordinary user | Sign in as the synthetic subscriber and inspect their normal admin menu and permitted pages. | The toolkit is not available to that user. If the existing page route is requested directly during authorized acceptance, access is denied before observations; no report is disclosed. |
| Multisite | Activate on an isolated multisite install for a site-admin test and inspect the report with an authorized administrator. | Public-registration and default-role findings remain UNKNOWN; no network registration policy is inferred. Record actual site/network activation scope and roles tested. |
| Read-only and privacy | With the plugin activated, compare controlled requests to an otherwise equivalent baseline. Inspect disposable database change records or before/after snapshots and outbound-request observation, excluding unrelated core activity. Repeat page rendering. | No plugin-induced persistent state change, outbound request, credential collection, raw account identifiers, site-specific paths or hidden telemetry. Record limitations if attribution cannot be established. |
| Deactivate | Deactivate using the normal Plugins screen and check the admin menu. | Menu entry disappears, no plugin error, no plugin-owned persistent state is introduced. |

## Evidence and exit criteria

Record one row per case with result PASS, FAIL or NOT RUN; exact candidate commit; actual environment versions; short synthetic evidence; and limitations. Never publish real site data, credentials, filesystem paths, user identifiers or sensitive host-specific findings. Do not publish a compatibility claim for untested versions.

Any failing, unexecuted or indeterminate mandatory case leaves real-platform acceptance pending. Do not deploy or release automatically. Keep normal isolated WordPress lifecycle changes separate from changes caused by this plugin. Destroy the disposable instances and synthetic data when finished.

The existing isolated tests and any CI result cover only lint and synthetic fixtures until these real-platform cases are separately executed and documented.

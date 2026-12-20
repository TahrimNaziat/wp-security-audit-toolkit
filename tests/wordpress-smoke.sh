#!/usr/bin/env bash
set -euo pipefail

# Only the disposable GitHub-hosted job is an approved target.
[[ "${GITHUB_ACTIONS:-}" == true && "${RUNNER_ENVIRONMENT:-}" == github-hosted ]]
: "${RUNNER_TEMP:?}" "${GITHUB_WORKSPACE:?}"
work="$(mktemp -d "$RUNNER_TEMP/wp-smoke.XXXXXX")"
server_pid=""
cleanup() {
  if [[ -n "$server_pid" ]]; then kill "$server_pid" 2>/dev/null || true; fi
  rm -rf -- "$work"
}
trap cleanup EXIT

version=6.9.12
url=http://127.0.0.1:8765
wp_root="$work/site"
mkdir "$wp_root"
curl --fail --silent --show-error --location --max-time 90 \
  https://github.com/wp-cli/wp-cli/releases/download/v2.12.0/wp-cli-2.12.0.phar \
  --output "$work/wp-cli.phar"
printf '%s  %s\n' ce34ddd838f7351d6759068d09793f26755463b4a4610a5a5c0a97b68220d85c "$work/wp-cli.phar" | sha256sum --check --status
wp=(php "$work/wp-cli.phar" "--path=$wp_root")
"${wp[@]}" core download --version="$version" --locale=en_US
"${wp[@]}" core verify-checksums --version="$version" --locale=en_US

# Runner-provided MySQL, fresh synthetic database and scoped temporary account.
sudo systemctl start mysql.service
db_password="$(openssl rand -hex 24)"
admin_password="$(openssl rand -hex 24)"
MYSQL_PWD=root mysql -u root <<SQL
CREATE DATABASE wp_smoke;
CREATE USER 'wp_smoke'@'localhost' IDENTIFIED BY '$db_password';
GRANT ALL PRIVILEGES ON wp_smoke.* TO 'wp_smoke'@'localhost';
SQL
"${wp[@]}" config create --dbname=wp_smoke --dbuser=wp_smoke --dbpass="$db_password" --dbhost=localhost --skip-salts
"${wp[@]}" config set WP_HTTP_BLOCK_EXTERNAL true --raw
"${wp[@]}" config set DISABLE_WP_CRON true --raw
"${wp[@]}" config set WP_ENVIRONMENT_TYPE local
# Use distinct per-run signing keys rather than relying on generated fallbacks.
for key in AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT; do
  "${wp[@]}" config set "$key" "$(openssl rand -hex 48)" --quiet
done
"${wp[@]}" core install --url="$url" --title='Disposable test' --admin_user=fixture-admin \
  --admin_password="$admin_password" --admin_email=fixture@example.invalid --skip-email
"${wp[@]}" core is-installed
# Explicit fixture URL: WP-CLI installation may normalize the global URL context.
"${wp[@]}" option update siteurl "$url" --quiet
"${wp[@]}" option update home "$url" --quiet
if [[ "$("${wp[@]}" option get siteurl)" != "$url" || "$("${wp[@]}" option get home)" != "$url" ]]; then
  printf 'FAIL: disposable site URL does not match loopback origin\\n' >&2; exit 1
fi
printf 'PASS: disposable site URL configured for loopback\\n'
printf 'WordPress version: %s\n' "$("${wp[@]}" core version)"
php --version | head -n 1
mysql --version
printf 'PASS: disposable WordPress installed\n'

plugin="$wp_root/wp-content/plugins/wp-security-audit-toolkit"
mkdir "$plugin"
cp "$GITHUB_WORKSPACE/wp-security-audit-toolkit.php" "$GITHUB_WORKSPACE/security-checks.php" "$plugin/"
"${wp[@]}" plugin activate wp-security-audit-toolkit
"${wp[@]}" plugin is-active wp-security-audit-toolkit
printf 'PASS: plugin activated\n'

# Only loopback HTTP; no public service or real user accounts.
php -S 127.0.0.1:8765 -t "$wp_root" >"$work/server.log" 2>&1 &
server_pid=$!
http=(curl --noproxy '*' --silent --show-error --fail --max-time 15)
ready=false
for attempt in {1..20}; do
  if "${http[@]}" "$url/wp-login.php" -o /dev/null 2>/dev/null; then ready=true; break; fi
  sleep 1
done
if [[ "$ready" != true ]]; then printf "FAIL: localhost login page unavailable\\n" >&2; exit 1; fi
printf "PASS: localhost login page ready\\n"
jar="$work/cookies.txt"
"${http[@]}" --cookie-jar "$jar" "$url/wp-login.php" -o /dev/null
login_status="$("${http[@]}" --cookie "$jar" --cookie-jar "$jar" --write-out '%{http_code}' \
  --data-urlencode 'log=fixture-admin' --data-urlencode "pwd=$admin_password" \
  --data-urlencode "redirect_to=$url/wp-admin/" --data-urlencode 'testcookie=1' \
  --data-urlencode 'wp-submit=Log In' "$url/wp-login.php" -o "$work/login.html")"
printf 'Login HTTP status: %s\\n' "$login_status"
if ! grep -q wordpress_logged_in_ "$jar"; then printf "FAIL: synthetic login did not issue expected cookie\\n" >&2; exit 1; fi
printf "PASS: synthetic administrator logged in\\n"
status="$("${http[@]}" --cookie "$jar" --output "$work/report.html" --write-out '%{http_code}' \
  "$url/wp-admin/tools.php?page=wp-security-audit-toolkit")"
printf 'Report HTTP status: %s\\n' "$status"
if [[ "$status" != 200 ]]; then printf "FAIL: report HTTP status was not 200\\n" >&2; exit 1; fi
if ! grep -Fq '<h1>WP Security Audit Toolkit</h1>' "$work/report.html"; then printf "FAIL: report heading absent\\n" >&2; exit 1; fi
for label in 'Admin HTTPS policy' 'Public registration' 'Registration default role' 'Automatic updater policy' 'Dashboard file modification policy'; do
  if ! grep -Fq "<th scope=\"row\">$label</th>" "$work/report.html"; then printf 'FAIL: expected finding absent: %s\\n' "$label" >&2; exit 1; fi
done
printf 'PASS: authenticated admin page rendered all five findings over localhost\n'

"${wp[@]}" plugin deactivate wp-security-audit-toolkit
[[ "$("${wp[@]}" plugin get wp-security-audit-toolkit --field=status)" == inactive ]]
status="$("${http[@]}" --cookie "$jar" --output "$work/tools.html" --write-out '%{http_code}' "$url/wp-admin/tools.php")"
[[ "$status" == 200 ]]
if grep -Fq 'page=wp-security-audit-toolkit' "$work/tools.html"; then
  printf 'FAIL: menu link remains after deactivation\n' >&2
  exit 1
fi
printf 'PASS: plugin deactivated and menu link absent\n'

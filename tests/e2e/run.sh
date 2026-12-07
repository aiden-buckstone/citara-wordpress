#!/usr/bin/env bash
# End-to-end checks against a real WordPress started by wp-env (needs Docker).
# Usage: npx @wordpress/env start && bash tests/e2e/run.sh
set -euo pipefail

BASE="${WP_BASE_URL:-http://localhost:8888}"
WP="npx --no-install wp-env run cli"
fail() { echo "FAIL: $*" >&2; exit 1; }
pass() { echo "ok - $*"; }

header() { # header <url> <name> [curl args...]
	local url="$1" name="$2"; shift 2
	curl -s -D - -o /dev/null "$@" "$url" | tr -d '\r' | awk -v n="$(echo "$name" | tr '[:upper:]' '[:lower:]')" -F': ' 'tolower($1)==n {print $2}' | tail -1
}
status() { curl -s -o /dev/null -w '%{http_code}' "$@"; }

$WP wp plugin activate citara >/dev/null
$WP wp rewrite structure '/%postname%/' --hard >/dev/null
$WP wp option update blog_public 1 >/dev/null
$WP wp post create --post_type=page --post_status=publish --post_title='About us' --post_excerpt='Who we are.' >/dev/null

# Served by WordPress as plain text, marked as ours.
[ "$(status "$BASE/llms.txt")" = 200 ] || fail "/llms.txt is not 200"
[[ "$(header "$BASE/llms.txt" content-type)" == text/plain* ]] || fail "wrong content type"
[ "$(header "$BASE/llms.txt" x-citara)" = llms ] || fail "marker header missing"
body="$(curl -s "$BASE/llms.txt")"
[[ "$body" == "# "* ]] || fail "file does not start with a title"
grep -q '^> ' <<<"$body" || fail "no summary line"
grep -q '\[About us\](.*/about-us/\?): Who we are\.' <<<"$body" || fail "published page not listed"
pass "serves /llms.txt"

# Conditional and HEAD requests.
etag="$(header "$BASE/llms.txt" etag)"
[ "$(status -H "If-None-Match: $etag" "$BASE/llms.txt")" = 304 ] || fail "no 304 for a matching ETag"
[ -z "$(curl -s -I "$BASE/llms.txt" -o /dev/null -w '%{size_download}' | tr -d 0)" ] || fail "HEAD returned a body"
[ "$(status "$BASE/llms.txt/")" = 404 ] || fail "trailing slash should not match"
pass "ETag, HEAD and exact path"

# Publishing a post rebuilds the file.
$WP wp post create --post_status=publish --post_title='Launch day' >/dev/null
curl -s "$BASE/llms.txt" | grep -q '\[Launch day\]' || fail "new post not listed after publishing"
[ "$(header "$BASE/llms.txt" etag)" != "$etag" ] || fail "ETag did not change"
pass "rebuilds on publish"

# Noindex pages are left out.
id="$($WP wp post create --post_type=page --post_status=publish --post_title='Hidden page' --porcelain | tr -dc '0-9')"
$WP wp post meta update "$id" _yoast_wpseo_meta-robots-noindex 1 >/dev/null
$WP wp post update "$id" --post_title='Hidden page' >/dev/null
! curl -s "$BASE/llms.txt" | grep -q 'Hidden page' || fail "noindex page listed"
pass "respects noindex"

# Custom content is served as written.
$WP wp option patch update citara_settings source custom >/dev/null
$WP wp option patch update citara_settings custom_text "# Custom
> Mine.

## Pages

- [Home](https://example.com/)" >/dev/null
[ "$(curl -s "$BASE/llms.txt" | head -1)" = "# Custom" ] || fail "custom text not served"
$WP wp option patch update citara_settings source basic >/dev/null
pass "custom source"

# Switching off returns WordPress's normal 404.
$WP wp option patch update citara_settings enabled 0 >/dev/null
[ "$(status "$BASE/llms.txt")" = 404 ] || fail "still served while switched off"
$WP wp option patch update citara_settings enabled 1 >/dev/null
pass "switch off"

# Static mode writes the file, deactivation removes it.
$WP wp option patch update citara_settings delivery static >/dev/null
$WP wp eval 'var_export( Citara\Llms\Static_File::write_current() );' | grep -q true || fail "static file not written"
$WP wp eval 'echo Citara\Llms\Static_File::is_ours() ? "yes" : "no";' | grep -q yes || fail "static file not recognised"
$WP wp plugin deactivate citara >/dev/null
$WP wp eval 'echo file_exists( ABSPATH . "llms.txt" ) ? "yes" : "no";' | grep -q no || fail "static file left after deactivation"
[ "$(status "$BASE/llms.txt")" = 404 ] || fail "still served after deactivation"
pass "static file and deactivation"

# A file the plugin did not write is never touched, and activation stands back.
$WP wp eval 'file_put_contents( ABSPATH . "llms.txt", "# Theirs\n" );' >/dev/null
$WP wp plugin activate citara >/dev/null
$WP wp option get citara_settings --format=json | grep -q '"enabled":false' || fail "activation did not stand back"
$WP wp eval 'echo file_get_contents( ABSPATH . "llms.txt" );' | grep -q '# Theirs' || fail "foreign file changed"
$WP wp eval 'unlink( ABSPATH . "llms.txt" );' >/dev/null
pass "foreign file left alone"

# Uninstall removes stored data.
$WP wp plugin deactivate citara >/dev/null
$WP wp plugin uninstall citara --skip-delete >/dev/null
[ "$($WP wp option get citara_settings 2>/dev/null || true)" = "" ] || fail "settings left after uninstall"
pass "uninstall"

echo "All end-to-end checks passed."

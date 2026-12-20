#!/bin/sh
# HTTP tests for the login redirect (also from the activation page), the theme
# settings page and the notice that recommends Buddy Extras.
#
# Runs against the local site over HTTP (curl) and WP-CLI: Buddy Classic must be
# active, with BuddyPress. The Wall, likes and Photos moved to the Buddy Classic
# Extras plugin, which has its own HTTP tests. This creates one member
# (bc-sec-a) and deletes it at the end.
#
# Usage: WP_CLI_BIN=/path/to/wp tests/http/run.sh
#        SITE_URL overrides the site address (default: the "home" option).
set -u
WP=${WP_CLI_BIN:-wp}
URL=${SITE_URL:-$("$WP" option get home 2>/dev/null)}
[ -n "$URL" ] || { echo "WP-CLI cannot reach the site; set WP_CLI_BIN to the site's wp wrapper."; exit 1; }
TMP=$(mktemp -d)
PASS=0
FAIL=0

ok() { PASS=$((PASS + 1)); echo "  ok   $1"; }
no() { FAIL=$((FAIL + 1)); echo "  FAIL $1"; }
mark() { [ -n "${LOGMARK:-}" ] && echo "=== $1" >> "$LOGMARK"; return 0; }
check() { mark "$2"; if [ "$1" = 0 ]; then ok "$2"; else no "$2"; fi; }
wpq() { "$WP" "$@" 2>/dev/null; }
# Runs PHP code in WordPress; extra arguments are available as $args.
ev() { code=$1; shift; printf '<?php %s' "$code" | "$WP" eval-file - "$@" 2>/dev/null; }

cleanup() {
	# KEEP=1 leaves the test members and their posts in place, for debugging.
	[ "${KEEP:-}" = 1 ] && return
	for u in bc-sec-a; do
		id=$(wpq user get "$u" --field=ID)
		[ -n "$id" ] && wpq user delete "$id" --yes > /dev/null
	done
	rm -rf "$TMP"
}
trap cleanup EXIT

# Logged-in cookie header for a user id (a real session, so nonces work).
cookie() {
	ev '$id=(int)$args[0]; $m=WP_Session_Tokens::get_instance($id); $e=time()+3600; $t=$m->create($e); echo LOGGED_IN_COOKIE."=".wp_generate_auth_cookie($id,$e,"logged_in",$t)."; ".AUTH_COOKIE."=".wp_generate_auth_cookie($id,$e,"auth",$t);' "$1" | tail -1
}
get() { curl -s -m 30 -b "$1" "$2"; }
# Prints a page for grep; grep -q may stop reading early, so ignore the broken pipe.
has() { printf '%s\n' "$1" 2>/dev/null; }

echo "== Setup"
cleanup 2> /dev/null
TMP=$(mktemp -d)
A=$(wpq user create bc-sec-a bc-sec-a@example.invalid --role=subscriber --display_name='Alice' --porcelain)
[ -n "$A" ] || { echo "could not create user"; exit 1; }
echo "  user $A"

echo "== Login redirect"
wpq user update "$A" --user_pass='bc-sec-pass-1' > /dev/null
login() { curl -s -m 30 -o /dev/null -w '%{redirect_url}' -e "$1" -b 'wordpress_test_cookie=WP%20Cookie%20check' --data-urlencode 'log=bc-sec-a' --data-urlencode 'pwd=bc-sec-pass-1' -d 'testcookie=1' "$URL/wp-login.php"; }
R=$(login "https://evil.example/phish")
case "$R" in https://evil.example*) no "a foreign Referer is not used as the login redirect ($R)";; "") no "login works (no redirect)";; *) ok "a foreign Referer is not used as the login redirect";; esac
R=$(login "$URL/groups/")
[ "$R" = "$URL/groups/" ]; check $? "logging in returns to the page on this site ($R)"
ACT=$(ev 'echo function_exists( "bp_get_activation_page" ) ? bp_get_activation_page() : "";' | tail -1)
if [ -n "$ACT" ]; then
	R=$(login "$ACT")
	[ "$R" = "$URL/" ]; check $? "logging in from the activation page leads to the home page ($R)"
fi

echo "== Settings page"
CK=$(cookie 1)
S=$(get "$CK" "$URL/wp-admin/themes.php?page=buddy_classic_settings_menu")
has "$S" | grep -q 'Buddy Extras and Slideshow'; check $? "the settings page points to Buddy Extras"
CS=$(cookie "$A")
get "$CS" "$URL/wp-admin/themes.php?page=buddy_classic_settings_menu" | grep -q 'Buddy Extras and Slideshow'; [ $? = 1 ]; check $? "a subscriber cannot open the settings page"

echo "== Buddy Extras notice"
META=buddy_classic_extras_notice_dismissed
BEFORE=$(wpq user meta get 1 "$META")
wpq user meta delete 1 "$META" > /dev/null
curl -s -m 30 -o /dev/null -b "$CK" "$URL/wp-admin/index.php?buddy-classic-dismiss-extras=1&_wpnonce=bad"
[ -z "$(wpq user meta get 1 "$META")" ]; check $? "the notice is not dismissed with a bad nonce"
if wpq plugin is-active buddy-extras; then
	get "$CK" "$URL/wp-admin/index.php" | grep -q 'buddy-classic-extras-notice'; [ $? = 1 ]; check $? "no notice while the plugin is active"
else
	D=$(get "$CK" "$URL/wp-admin/index.php")
	has "$D" | grep -q 'buddy-classic-extras-notice'; check $? "the notice shows while the plugin is not active"
	DL=$(has "$D" | grep -o 'href="[^"]*buddy-classic-dismiss-extras=1[^"]*"' | head -1 | sed 's/^href="//; s/"$//; s/&#038;/\&/g; s/&amp;/\&/g')
	case "$DL" in /*) DL="$(printf '%s' "$URL" | sed -E 's#^(https?://[^/]+).*#\1#')$DL";; esac
	curl -s -m 30 -o /dev/null -b "$CK" "$DL"
	[ "$(wpq user meta get 1 "$META")" = 1 ]; check $? "the Dismiss link dismisses the notice"
	get "$CK" "$URL/wp-admin/index.php" | grep -q 'buddy-classic-extras-notice'; [ $? = 1 ]; check $? "a dismissed notice stays hidden"
fi
if [ -n "$BEFORE" ]; then wpq user meta update 1 "$META" "$BEFORE" > /dev/null; else wpq user meta delete 1 "$META" > /dev/null; fi

echo
echo "passed: $PASS, failed: $FAIL"
[ "$FAIL" = 0 ]

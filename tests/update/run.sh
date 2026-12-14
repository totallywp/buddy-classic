#!/usr/bin/env bash
# Update-path test: proves a site updates from one release to the next the way
# it will from GitHub, without GitHub.
#
# 1. Builds two releases with .github/scripts/build.sh (the script the Release
#    workflow runs) from the working tree: the current version ("old") and a
#    fake 9.9.9 ("new", versions bumped in a temporary copy only).
# 2. Serves the new one with `php -S` on 127.0.0.1:8080 in GitHub's layout
#    (releases/latest/download/update.json, releases/download/<tag>/<zip>).
# 3. Unzips the old release into a scratch folder, wp-content/themes/$SCRATCH,
#    and runs WP-CLI with tests/update/hooks.php, which makes that copy the
#    running theme for the WP-CLI process only and points its updater at the
#    test server (the override is honoured on local/development sites only).
# 4. Checks: the update is offered with the right package and details; a
#    pre-release, a release this site can't run and a missing update.json are
#    not offered; the git checkout is never offered an update; `wp theme update`
#    installs 9.9.9 into the same folder; the checkout is untouched.
# 5. Removes the scratch folder, the test server and the cached answers.
#
# The real Theme_Upgrader downloads, unpacks and installs the zip. While it
# replaces the "running" scratch theme, WordPress turns maintenance mode on for
# a moment, as it does for any update of the active theme.
#
# Usage: WP_CLI_BIN=../../../../dev/wp PHP=/path/to/php tests/update/run.sh
#        (PHP builds the zips; `php` from PATH by default)

set -euo pipefail

DIR=$(cd "$(dirname "$0")" && pwd)
REPO=$(cd "$DIR/../.." && pwd)
WP=${WP_CLI_BIN:-wp}
PHP=${PHP:-php}
SLUG=buddy-classic
KIND=theme
SCRATCH=${SCRATCH:-buddy-classic-updatetest}
PORT=8080                 # WordPress only downloads packages from ports 80, 443 and 8080.
URL="http://127.0.0.1:$PORT"
NEW=9.9.9
PARENT=$(dirname "$REPO") # wp-content/themes
TARGET="$PARENT/$SCRATCH"
WORK=$(mktemp -d)
SERVER=""
FAILED=0

[ "$SCRATCH" != "$(basename "$REPO")" ] || { echo "SCRATCH must not be the repo folder"; exit 2; }
[ ! -e "$TARGET" ] || { echo "$TARGET already exists; remove it first"; exit 2; }
if lsof -nP -iTCP:$PORT -sTCP:LISTEN > /dev/null 2>&1; then echo "Port $PORT is in use"; exit 2; fi

# Each call gets its own empty WP-CLI cache: with the shared one, an update can
# install a zip an earlier run cached instead of the one just built.
wpt() { WP_CLI_CACHE_DIR="$(mktemp -d "$WORK/wp-cli-cache.XXXXXX")" UPDATE_TEST_URL="$URL" UPDATE_TEST_SLUG="$SCRATCH" "$WP" --require="$DIR/hooks.php" "$@"; }
pass() { echo "  ok   $1"; }
fail() { echo "  FAIL $1"; FAILED=1; }
check() { if [ "$2" = "$3" ]; then pass "$1"; else fail "$1 (expected '$3', got '$2')"; fi; }

cleanup() {
	[ -n "$SERVER" ] && kill "$SERVER" 2> /dev/null || true
	case "$TARGET" in */"$SCRATCH") rm -rf "$TARGET" ;; esac
	"$WP" transient delete buddy_classic_github_release --network > /dev/null 2>&1 || true
	"$WP" transient delete update_themes --network > /dev/null 2>&1 || true
	rm -rf "$WORK"
}
trap cleanup EXIT

[ "$("$WP" eval 'echo wp_get_environment_type();')" = local ] || [ "$("$WP" eval 'echo wp_get_environment_type();')" = development ] || { echo "Needs a local or development site (WP_ENVIRONMENT_TYPE)"; exit 2; }

OLD=$(sed -n "s/.*define( 'BUDDY_CLASSIC_VERSION', '\([^']*\)'.*/\1/p" "$REPO/inc/init.php")
CHECKOUT_HEAD=$(git -C "$REPO" rev-parse HEAD)
CHECKOUT_STATUS=$(git -C "$REPO" status --porcelain | shasum)
BEFORE=$(ls "$PARENT")

echo "== Build $OLD and $NEW with .github/scripts/build.sh"
copy_tree() { mkdir -p "$1"; (cd "$REPO" && git ls-files -z -co --exclude-standard | tar --null -T - -c -f -) | tar -x -f - -C "$1"; }
copy_tree "$WORK/old"
# The readme may only hold the entry of the next release yet; the old build needs one for its own version.
grep -q "^= $OLD =" "$WORK/old/readme.txt" || sed -i.bak -E "s/^== Changelog ==$/== Changelog ==\n\n= $OLD =\n* Update-path test: the installed version./" "$WORK/old/readme.txt"
rm -f "$WORK/old/readme.txt.bak"
copy_tree "$WORK/new"
sed -i.bak -E "s/^(Version:[[:space:]]+).*/\1$NEW/" "$WORK/new/style.css"
sed -i.bak -E "s/(define\( 'BUDDY_CLASSIC_VERSION', ')[^']*/\1$NEW/" "$WORK/new/inc/init.php"
sed -i.bak -E "s/^Stable tag:.*/Stable tag: $NEW/" "$WORK/new/readme.txt"
sed -i.bak -E "s/^== Changelog ==$/== Changelog ==\n\n= $NEW =\n* Update-path test build./" "$WORK/new/readme.txt"
rm "$WORK/new/"*.bak "$WORK/new/inc/"*.bak
PHP="$PHP" "$WORK/old/.github/scripts/build.sh" "v$OLD" > /dev/null
PHP="$PHP" "$WORK/new/.github/scripts/build.sh" "v$NEW" | tail -1

mkdir -p "$WORK/srv/releases/latest/download" "$WORK/srv/releases/download/v$NEW"
cp "$WORK/new/build/$SLUG.zip" "$WORK/srv/releases/download/v$NEW/"
cp "$WORK/new/build/update.json" "$WORK/update.json"
serve_json() { "$PHP" -r '$j = json_decode( file_get_contents( $argv[1] ), true ); foreach ( array_slice( $argv, 2 ) as $kv ) { list( $k, $v ) = explode( "=", $kv, 2 ); $j[ $k ] = $v; } echo json_encode( $j );' "$WORK/update.json" "$@" > "$WORK/srv/releases/latest/download/update.json"; }
serve_json
"$PHP" -S "127.0.0.1:$PORT" -t "$WORK/srv" > "$WORK/server.log" 2>&1 &
SERVER=$!
for _ in 1 2 3 4 5 6 7 8 9 10; do curl -sf "$URL/releases/latest/download/update.json" > /dev/null && break; sleep 0.3; done

echo "== Install $OLD into $KIND folder $SCRATCH"
mkdir -p "$WORK/unzip"
unzip -q "$WORK/old/build/$SLUG.zip" -d "$WORK/unzip"
mv "$WORK/unzip/$SLUG" "$TARGET"

# Asks WordPress for updates from scratch and prints "version|package|details".
offered() {
	wpt eval '
		Buddy_Classic_Updater::flush();
		delete_site_transient( "update_themes" );
		wp_update_themes();
		$u = get_site_transient( "update_themes" )->response[ getenv( "UPDATE_TEST_SLUG" ) ] ?? null;
		echo $u ? $u["new_version"] . "|" . $u["package"] . "|" . $u["url"] : "none";
	'
}

echo "== Checks"
check "scratch copy runs its own updater" "$(wpt eval 'echo Buddy_Classic_Updater::stylesheet() . "|" . ( Buddy_Classic_Updater::is_checkout() ? "checkout" : "copy" );')" "$SCRATCH|copy"
check "scratch copy is version $OLD" "$(wpt eval 'echo wp_get_theme( getenv( "UPDATE_TEST_SLUG" ) )->get( "Version" );')" "$OLD"

OFFER=$(offered)
check "update $NEW is offered" "${OFFER%%|*}" "$NEW"
PKG=$(cut -d'|' -f2 <<< "$OFFER")
check "package is the release zip, never a source zip" "$PKG" "$URL/releases/download/v$NEW/$SLUG.zip"
case "$(cut -d'|' -f3 <<< "$OFFER")" in *admin-post.php?action=buddy_classic_update_details) pass "details link points at the details page" ;; *) fail "details link: $OFFER" ;; esac
DETAILS=$(wpt eval 'echo Buddy_Classic_Updater::details_html();')
grep -q "Buddy Classic $NEW" <<< "$DETAILS" && grep -q "Update-path test build" <<< "$DETAILS" && grep -q "<h2>Changelog</h2>" <<< "$DETAILS" && pass "details show version and changelog" || fail "details: $DETAILS"
check "the git checkout is never offered an update" "$(UPDATE_TEST_URL="$URL" "$WP" --require="$DIR/hooks.php" eval 'var_export( Buddy_Classic_Updater::update_info( false, array(), get_template() ) );')" "false"

serve_json "tag=v$NEW-beta.1"
check "a pre-release is not offered" "$(offered)" "none"
serve_json "requires_php=99.0"
OFFER=$(offered)
check "a release needing PHP 99 is listed without a package" "$(cut -d'|' -f1,2 <<< "$OFFER")" "$NEW|"
serve_json "requires=99.0"
check "a release needing WordPress 99 is listed without a package" "$(offered | cut -d'|' -f1,2)" "$NEW|"
wpt theme update "$SCRATCH" > "$WORK/update-incompatible.log" 2>&1 || true
check "an incompatible release is not installed" "$(wpt eval 'echo wp_get_theme( getenv( "UPDATE_TEST_SLUG" ) )->get( "Version" );')" "$OLD"
rm "$WORK/srv/releases/latest/download/update.json"
check "no update.json: nothing offered" "$(offered)" "none"
check "no update.json: the reason is kept" "$(wpt eval 'echo Buddy_Classic_Updater::cached_state()["error"];')" "No published release with update information found on GitHub yet."

serve_json
offered > /dev/null
echo "== wp $KIND update $SCRATCH"
wpt theme update "$SCRATCH" > "$WORK/update.log" 2>&1 || true
sed 's/^/     /' "$WORK/update.log"
check "version after the update" "$(wpt eval 'echo wp_get_theme( getenv( "UPDATE_TEST_SLUG" ) )->get( "Version" );')" "$NEW"
check "installed files are version $NEW" "$(sed -n 's/^Version:[[:space:]]*//p' "$TARGET/style.css")" "$NEW"
check "folder name is kept" "$([ -d "$PARENT/$SCRATCH" ] && echo 1 || echo 0)" "1"
check "no other folder was created" "$(comm -13 <(echo "$BEFORE") <(ls "$PARENT") | tr '\n' ' ')" "$SCRATCH "
check "no update is offered any more" "$(offered)" "none"
check "WordPress lists $NEW as current" "$(wpt eval 'echo get_site_transient( "update_themes" )->no_update[ getenv( "UPDATE_TEST_SLUG" ) ]["new_version"] ?? "missing";')" "$NEW"
check "the release cache was cleared and refilled" "$(wpt eval 'echo Buddy_Classic_Updater::cached_state()["release"]["version"];')" "$NEW"
check "the git checkout is untouched" "$(git -C "$REPO" rev-parse HEAD) $(git -C "$REPO" status --porcelain | shasum)" "$CHECKOUT_HEAD $CHECKOUT_STATUS"
grep -qF "Downloading update from $URL/releases/download/v$NEW/$SLUG.zip" "$WORK/update.log" && pass "the zip was downloaded from the test server" || fail "the zip was not downloaded from the test server"

echo
if [ "$FAILED" = 0 ]; then echo "All update-path checks passed."; else echo "Update-path checks FAILED."; exit 1; fi

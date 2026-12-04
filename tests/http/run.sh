#!/bin/sh
# HTTP tests for the Wall, likes and Photos handlers and the settings page.
#
# Runs against the local site over HTTP (curl) and WP-CLI: Buddy Classic must be
# active, with BuddyPress (activity, friends) and the Wall and Photos modules on.
# It creates two members (bc-sec-a, bc-sec-b) and deletes them, with everything
# they posted, at the end.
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
	for u in bc-sec-a bc-sec-b; do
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
ajax() { ck=$1; ref=$2; shift 2; curl -s -m 60 -b "$ck" -e "$ref" "$URL/wp-admin/admin-ajax.php" "$@"; }
field() { sed -n "s/.*name=\"$1\" value=\"\([^\"]*\)\".*/\1/p" | head -1; }
last_activity() { ev 'global $wpdb; echo (int) $wpdb->get_var( $wpdb->prepare( "SELECT id FROM {$wpdb->base_prefix}bp_activity WHERE user_id = %d ORDER BY id DESC LIMIT 1", (int) $args[0] ) );' "$1"; }
# Prints a page for grep; grep -q may stop reading early, so ignore the broken pipe.
has() { printf '%s\n' "$1" 2>/dev/null; }
ameta() { ev 'echo bp_activity_get_meta( (int) $args[0], $args[1] );' "$1" "$2"; }

echo "== Setup"
cleanup 2> /dev/null
TMP=$(mktemp -d)
A=$(wpq user create bc-sec-a bc-sec-a@example.invalid --role=subscriber --display_name='<script>alert(1)</script>Alice' --porcelain)
B=$(wpq user create bc-sec-b bc-sec-b@example.invalid --role=subscriber --display_name='Bob' --porcelain)
[ -n "$A" ] && [ -n "$B" ] || { echo "could not create users"; exit 1; }
ev 'foreach ( $args as $id ) { xprofile_set_field_data( 1, (int) $id, get_userdata( (int) $id )->display_name ); }' "$A" "$B" > /dev/null
CA=$(cookie "$A")
CB=$(cookie "$B")
# Profile URLs without the trailing slash.
PA=$(ev 'echo untrailingslashit( bp_members_get_user_url( (int) $args[0] ) );' "$A")
PB=$(ev 'echo untrailingslashit( bp_members_get_user_url( (int) $args[0] ) );' "$B")
echo "  users $A, $B"

echo "== Wall"
NONCE=$(get "$CA" "$PA/" | field _wpnonce_post_update)
ajax "$CA" "$PB/" -d action=post_update --data-urlencode "_wpnonce_post_update=$NONCE" --data-urlencode 'content=Not a friend yet' > /dev/null
ACT=$(last_activity "$A")
[ "$ACT" -gt 0 ] && [ -z "$(ameta "$ACT" buddy_classic_wall_action)" ]; check $? "a non-friend's post is not stored as a Wall post"
ev 'friends_add_friend( (int) $args[0], (int) $args[1], true );' "$A" "$B" > /dev/null
NONCE=$(get "$CA" "$PB/" | field _wpnonce_post_update)
[ -n "$NONCE" ]; check $? "post form nonce on another member's profile"
R=$(ajax "$CA" "$PB/" -d action=post_update --data-urlencode "_wpnonce_post_update=$NONCE" --data-urlencode 'content=Hello Bob <script>alert(2)</script>')
has "$R" | grep -q 'activity-item'; check $? "posting on another member's profile returns the new item"
ACT=$(last_activity "$A")
C=$(ev 'echo bp_activity_get( array( "in" => (int) $args[0], "show_hidden" => true ) )["activities"][0]->content;' "$ACT")
has "$C" | grep -q '>@bc-sec-b</a> Hello'; check $? "the post mentions the profile owner"
has "$C" | grep -q '<script'; [ $? = 1 ]; check $? "script tags are stripped from the content"
W=$(ameta "$ACT" buddy_classic_wall_action)
has "$W" | grep -q 'wrote on'; check $? "the 'wrote on ... Wall' action is stored"
has "$W" | grep -q '<script'; [ $? = 1 ]; check $? "the display name is escaped in the stored action"
R=$(ajax "$CA" "$PB/" -d action=post_update -d '_wpnonce_post_update=bad' -d 'content=x' -o /dev/null -w '%{http_code}')
[ "$R" = 403 ]; check $? "posting with a bad nonce is refused ($R)"
get "$CB" "$PB/" | grep -q '&lt;script&gt;alert(1)&lt;/script&gt;Alice\|Alice'; check $? "the item shows on the profile owner's Wall"
get "$CB" "$PB/" | grep -q '<script>alert(1)'; [ $? = 1 ]; check $? "no unescaped display name on the Wall"

echo "== Activity filter (SQL)"
: > "$TMP/x"
# URL-encoded: activity_update / activity_update' OR 1=1 --  / x\' UNION SELECT user_pass FROM wp_users --
for f in "activity_update" "activity_update%27%20OR%201%3D1%20--%20" "x%5C%27%20UNION%20SELECT%20user_pass%20FROM%20wp_users%20--%20"; do
	code=$(curl -s -m 30 -o "$TMP/page" -w '%{http_code}' -b "$CB; bp-activity-filter=$f" "$PB/")
	echo "$code" >> "$TMP/x"
done
grep -vq 200 "$TMP/x"; [ $? = 1 ]; check $? "Wall pages load with hostile filter cookies"
R=$(ajax "$CB" "$PB/" -d action=activity_widget_filter -d 'filter=activity_update%27%20OR%201%3D1' -d scope=all -d page=1)
has "$R" | grep -qi 'database error'; [ $? = 1 ]; check $? "no database error from a hostile AJAX filter"

echo "== Likes"
FAV=$(get "$CB" "$PB/" | grep -o "href=\"[^\"]*favorite/$ACT/?_wpnonce=[^\"]*\"" | head -1 | sed 's/.*_wpnonce=\([^"&]*\).*/\1/')
[ -n "$FAV" ]; check $? "the Like link carries a nonce"
R=$(ajax "$CB" "$PB/" -d action=activity_mark_fav -d "id=$ACT")
[ "$R" = "-1" ]; check $? "like without a nonce is refused ($R)"
R=$(ajax "$CB" "$PB/" -d action=activity_mark_fav -d "id=$ACT" -d "nonce=$FAV")
has "$R" | grep -q '"like_count":1'; check $? "like with the nonce works"
has "$R" | grep -q 'You like this'; check $? "the like text is returned"
R=$(ajax "" "$PB/" -d action=activity_mark_fav -d "id=$ACT" -d "nonce=$FAV")
[ "$R" = "0" ]; check $? "logged-out like is not handled ($R)"
R=$(ajax "$CB" "$PB/" -d action=activity_mark_unfav -d "id=$ACT" -d "nonce=$FAV")
has "$R" | grep -q '"like_count":0'; check $? "unlike works"

echo "== Photo upload"
ev '$i=imagecreatetruecolor(320,240); imagefill($i,0,0,imagecolorallocate($i,200,40,40)); imagejpeg($i,$args[0]); imagepng($i,$args[1]);' "$TMP/photo.jpg" "$TMP/photo.png" > /dev/null
printf '<?php echo "pwned"; ?>' > "$TMP/shell.jpg"
printf 'GIF89a<?php echo 1; ?>' > "$TMP/fake.php.gif"
printf '<svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"/>' > "$TMP/x.svg"
NONCE=$(get "$CA" "$PA/" | field _wpnonce_post_update)
up() { ck=$1; f=$2; shift 2; curl -s -m 60 -b "$ck" -e "$PA/" -F action=buddy_classic_post_picture -F "_wpnonce_post_update=$NONCE" -F "file=@$f$*" "$URL/wp-admin/admin-ajax.php"; }
R=$(up "$CA" "$TMP/photo.jpg")
AID=$(echo "$R" | sed -n 's/.*"attachment_id":\([0-9]*\).*/\1/p')
[ -n "$AID" ] && [ "$AID" -gt 0 ]; check $? "a JPEG uploads ($R)"
# The same JPEG with an EXIF Orientation of 6 (rotate 90 degrees): WordPress itself rotates it.
python3 -c 'import sys; d=open(sys.argv[1],"rb").read(); t=b"MM\x00*\x00\x00\x00\x08\x00\x01\x01\x12\x00\x03\x00\x00\x00\x01\x00\x06\x00\x00\x00\x00\x00\x00"; a=b"Exif\x00\x00"+t; open(sys.argv[2],"wb").write(d[:2]+b"\xff\xe1"+(len(a)+2).to_bytes(2,"big")+a+d[2:])' "$TMP/photo.jpg" "$TMP/rotated.jpg"
R=$(up "$CA" "$TMP/rotated.jpg")
RID=$(echo "$R" | sed -n 's/.*"attachment_id":\([0-9]*\).*/\1/p')
DIM=$(ev '$m = wp_get_attachment_metadata( (int) $args[0] ); echo $m["width"] . "x" . $m["height"];' "${RID:-0}")
[ "$DIM" = "240x320" ]; check $? "a JPEG with EXIF orientation is stored rotated ($DIM)"
R=$(up "$CA" "$TMP/photo.png" ";filename=../../evil.png")
has "$R" | grep -q '"attachment_id"'; check $? "a PNG with a path in its name uploads"
P=$(ev 'echo get_attached_file( (int) $args[0] );' "$(echo "$R" | sed -n 's/.*"attachment_id":\([0-9]*\).*/\1/p')")
case "$P" in */uploads/*/evil*.png) ok "the client path is dropped from the file name";; *) no "the client path is dropped from the file name ($P)";; esac
R=$(up "$CA" "$TMP/shell.jpg" ";type=image/jpeg")
has "$R" | grep -q '"error":true'; check $? "PHP disguised as a JPEG is refused"
R=$(up "$CA" "$TMP/fake.php.gif" ";type=image/gif")
P=$(ev 'echo get_attached_file( (int) $args[0] );' "$(echo "$R" | sed -n 's/.*"attachment_id":\([0-9]*\).*/\1/p')")
case "$P" in *.php|*.php.*) no "a .php.gif name is made harmless ($P)";; *) ok "a .php.gif name is made harmless (${P##*/})";; esac
R=$(up "$CA" "$TMP/x.svg" ";type=image/svg+xml")
has "$R" | grep -q '"error":true'; check $? "SVG is refused"
R=$(curl -s -m 60 -b "$CA" -F action=buddy_classic_post_picture -F "file=@$TMP/photo.jpg" "$URL/wp-admin/admin-ajax.php")
has "$R" | grep -q '"error":true'; check $? "upload without a nonce is refused"
R=$(curl -s -m 60 -F action=buddy_classic_post_picture -F "file=@$TMP/photo.jpg" "$URL/wp-admin/admin-ajax.php")
[ "$R" = "0" ]; check $? "logged-out upload is not handled ($R)"

echo "== Photo post"
LINK=$(ev 'echo wp_get_attachment_url( (int) $args[0] );' "$AID")
R=$(ajax "$CA" "$PA/" -d action=post_update --data-urlencode "_wpnonce_post_update=$NONCE" --data-urlencode "content=My photo <a target=\"_blank\" class=\"buddyboss-pics-picture-link\" href=\"$LINK\" title=\"photo\">photo</a>" -d "has_pic[attachment_id]=$AID")
PACT=$(last_activity "$A")
[ -n "$AID" ] && [ "$(ameta "$PACT" buddy_classic_pics_aid)" = "$AID" ]; check $? "posting with an own photo stores it"
ameta "$PACT" buddy_classic_pics_action | grep -q '<script'; [ $? = 1 ]; check $? "the photo action escapes the display name"
NB=$(get "$CB" "$PB/" | field _wpnonce_post_update)
ajax "$CB" "$PB/" -d action=post_update --data-urlencode "_wpnonce_post_update=$NB" --data-urlencode "content=Stolen <a class=\"buddyboss-pics-picture-link\" href=\"$LINK\">x</a>" -d "has_pic[attachment_id]=$AID" > /dev/null
BACT=$(last_activity "$B")
[ "$BACT" -gt 0 ] && [ -z "$(ameta "$BACT" buddy_classic_pics_aid)" ]; check $? "someone else's photo cannot be attached"
G=$(get "$CB" "$PA/pictures/")
has "$G" | grep -q 'buddyboss-pics-grid'; check $? "the Pictures tab lists the photo"
has "$G" | grep -q 'Photos <span>1</span>'; check $? "the Photos tab counts 1 photo"
SP=$(get "$CB" "$PA/activity/$PACT/?buddy_classic_ajax_pic_page=true")
has "$SP" | grep -q 'buddyboss-popup-content'; check $? "the photo page loads"
has "$SP" | grep -q '<img src="http'; check $? "the photo page shows the image"

echo "== Photo delete"
DN=$(get "$CA" "$PA/" | grep -o "href=\"[^\"]*/delete/$PACT/?_wpnonce=[^\"]*\"" | head -1 | sed 's/.*_wpnonce=\([^"&]*\).*/\1/')
R=$(ajax "$CB" "$PA/" -d action=delete_activity -d "id=$PACT" -d "_wpnonce=$DN")
[ -n "$(ameta "$PACT" buddy_classic_pics_aid)" ]; check $? "another member cannot delete the photo post"
R=$(ajax "$CA" "$PA/" -d action=delete_activity -d "id=$PACT" -d "_wpnonce=$DN")
get "$CB" "$PA/pictures/" | grep -q 'Photos <span>0</span>'; check $? "deleting the post removes the photo from the Pictures tab"
ajax "$CA" "$PA/" -d action=post_update --data-urlencode "_wpnonce_post_update=$NONCE" --data-urlencode "content=Again <a class=\"buddyboss-pics-picture-link\" href=\"$LINK\">x</a>" -d "has_pic[attachment_id]=$AID" > /dev/null
PACT=$(last_activity "$A")
wpq post delete "$AID" --force > /dev/null
[ -z "$(ev 'echo (int) bp_activity_get( array( "in" => (int) $args[0], "show_hidden" => true ) )["total"];' "$PACT" | grep -v '^0$')" ]; check $? "deleting the attachment removes its activity post"

echo "== Login redirect"
wpq user update "$A" --user_pass='bc-sec-pass-1' > /dev/null
login() { curl -s -m 30 -o /dev/null -w '%{redirect_url}' -e "$1" -b 'wordpress_test_cookie=WP%20Cookie%20check' --data-urlencode 'log=bc-sec-a' --data-urlencode 'pwd=bc-sec-pass-1' -d 'testcookie=1' "$URL/wp-login.php"; }
R=$(login "https://evil.example/phish")
case "$R" in https://evil.example*) no "a foreign Referer is not used as the login redirect ($R)";; "") no "login works (no redirect)";; *) ok "a foreign Referer is not used as the login redirect";; esac
R=$(login "$URL/groups/")
[ "$R" = "$URL/groups/" ]; check $? "logging in returns to the page on this site ($R)"

echo "== Settings page (CSRF)"
CK=$(cookie 1)
BEFORE=$(wpq option get buddy_classic_pics_on)
curl -s -m 30 -o /dev/null -b "$CK" -d pics=0 -d wall=0 "$URL/wp-admin/themes.php?page=buddy_classic_settings_menu"
[ "$(wpq option get buddy_classic_pics_on)" = "$BEFORE" ]; check $? "settings are not changed without a nonce"
SN=$(get "$CK" "$URL/wp-admin/themes.php?page=buddy_classic_settings_menu" | field _wpnonce)
curl -s -m 30 -o /dev/null -b "$CK" -d pics=0 -d wall=1 -d "_wpnonce=$SN" "$URL/wp-admin/themes.php?page=buddy_classic_settings_menu"
[ "$(wpq option get buddy_classic_pics_on)" = "" ] || [ "$(wpq option get buddy_classic_pics_on)" = 0 ]; check $? "settings are saved with the nonce"
curl -s -m 30 -o /dev/null -b "$CK" -d "pics=$BEFORE" -d wall=1 -d "_wpnonce=$SN" "$URL/wp-admin/themes.php?page=buddy_classic_settings_menu"
[ "$(wpq option get buddy_classic_pics_on)" = "$BEFORE" ]; check $? "settings restored"
CS=$(cookie "$A")
get "$CS" "$URL/wp-admin/themes.php?page=buddy_classic_settings_menu" | grep -q 'buddy_classic_admin_update'; [ $? = 1 ]; check $? "a subscriber cannot open the settings page"

echo
echo "passed: $PASS, failed: $FAIL"
[ "$FAIL" = 0 ]

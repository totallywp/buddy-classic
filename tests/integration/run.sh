#!/bin/sh
# Integration tests for the BuddyBoss 3.x and 4.x migration, the back-compat layer,
# the counts in the directory tabs, the header extras and login logo, and the
# empty Left Sidebar, the template pack notice, the starter file message, Slides
# and the names Photos are found under.
#
# Runs against a real WordPress site through WP-CLI (no Docker, no test database):
# Buddy Classic must be the active theme and BuddyPress (activity component) active.
# The tests seed their own data and restore everything they touch.
#
# Usage: tests/integration/run.sh            (uses `wp` from PATH)
#        WP_CLI_BIN=/path/to/wp tests/integration/run.sh
#        composer test                        (same, honours WP_CLI_BIN)
set -e
DIR=$(cd "$(dirname "$0")" && pwd)
WP=${WP_CLI_BIN:-wp}

echo "== Migration"
"$WP" eval-file "$DIR/test-migration.php"

echo "== Migration from BuddyBoss 4.x"
"$WP" eval-file "$DIR/test-migration-4x.php"

echo "== Back-compat (deprecated.php)"
"$WP" --require="$DIR/child-theme-stub.php" eval-file "$DIR/test-deprecated.php"

echo "== Counts in the directory tabs"
"$WP" eval-file "$DIR/test-counts.php"

echo "== Header extras and the login logo"
"$WP" eval-file "$DIR/test-header.php"

echo "== Empty Left Sidebar"
"$WP" eval-file "$DIR/test-sidebars.php"

echo "== BP Legacy template pack notice"
"$WP" eval-file "$DIR/test-template-pack.php"

echo "== The starter file message"
"$WP" eval-file "$DIR/test-starter-file.php"

echo "== Who runs Slides, beside the Buddy Extras of this site"
"$WP" eval-file "$DIR/test-slides-owner.php"

echo "== Who runs Slides, with Buddy Extras active but not loaded"
"$WP" --skip-plugins=buddy-extras eval-file "$DIR/test-slides-owner.php"

echo "== Slides, run by the theme"
"$WP" --require="$DIR/without-buddy-extras.php" eval-file "$DIR/test-slides.php"

echo "== Photos, beside the Buddy Extras of this site"
"$WP" eval-file "$DIR/test-photos-names.php"

echo "== Photos under the photos plugin's own names alone"
"$WP" --skip-plugins=buddy-extras eval-file "$DIR/test-photos-names.php"

echo "== Photos under Buddy Extras' old names alone"
"$WP" --skip-plugins=buddy-extras,buddy-media --require="$DIR/old-photos-names-stub.php" eval-file "$DIR/test-photos-names.php"

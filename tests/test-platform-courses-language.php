<?php
/**
 * Standalone tests for one course per translation group in the visitor's language.
 * Run with: php tests/test-platform-courses-language.php
 */
$root  = dirname( __DIR__ );
$theme = $root . '/wp-theme/prospergenics-2026';
$failures = 0;
function ok( $cond, $msg ) { global $failures; if ( $cond ) { echo "  PASS  $msg\n"; } else { echo "  FAIL  $msg\n"; $failures++; } }

define( 'ABSPATH', sys_get_temp_dir() . '/pg-courses-language-test/' );
define( 'HOUR_IN_SECONDS', 3600 );
function add_action() {}
require $theme . '/inc/courses/language.php';

$rows = array(
	array( 'id' => 10, 'group' => 'academy-1', 'lang' => 'en' ),
	array( 'id' => 11, 'group' => 'academy-1', 'lang' => 'nl' ),
	array( 'id' => 20, 'group' => 'academy-2', 'lang' => 'en' ),
	array( 'id' => 30, 'group' => 'academy-3', 'lang' => 'nl' ),
	array( 'id' => 31, 'group' => 'academy-3', 'lang' => 'de' ),
	array( 'id' => 40, 'group' => '',          'lang' => 'en' ),
	array( 'id' => 41, 'group' => '',          'lang' => 'nl' ),
);
echo "Dutch visitor\n";
$h = prospergenics_courses_hidden_translation_ids( $rows, 'nl' );
ok( $h === array( 10, 31 ), 'pair shows the Dutch one, the English one is hidden; nl+de group keeps nl' );
ok( ! in_array( 20, $h, true ), 'English-only course still shows (fallback to English)' );
ok( ! in_array( 40, $h, true ) && ! in_array( 41, $h, true ), 'courses without a group are never hidden' );
echo "English visitor\n";
$h = prospergenics_courses_hidden_translation_ids( $rows, 'en' );
ok( $h === array( 11, 31 ), 'pair shows the English one; nl+de group (no English) keeps the oldest' );
echo "A language with no versions\n";
$h = prospergenics_courses_hidden_translation_ids( $rows, 'fr' );
ok( $h === array( 11, 31 ), 'falls back to English, else the oldest' );
ok( prospergenics_courses_hidden_translation_ids( array(), 'nl' ) === array(), 'no courses, nothing hidden' );
ok( prospergenics_courses_hidden_translation_ids( array( array( 'id' => 5, 'group' => 'x', 'lang' => 'nl' ) ), 'en' ) === array(), 'a group of one is never hidden' );
ok( prospergenics_courses_hidden_translation_ids( $rows, 'NL' ) === array( 10, 31 ), 'language code is case-insensitive' );

echo "Wiring\n";
$loader = file_get_contents( $theme . '/inc/platform-courses.php' );
ok( false !== strpos( $loader, "'listings', 'language'" ), 'loader requires the language module' );
$engine = file_get_contents( $theme . '/inc/search/engine.php' );
ok( false !== strpos( $engine, 'prospergenics_courses_drop_translations' ), '/find/ drops translations' );
$src = file_get_contents( $theme . '/inc/courses/language.php' );
ok( false !== strpos( $src, "is_post_type_archive( 'pg_course' )" ), 'the catalogue query is filtered' );

echo $failures ? "\n$failures FAILED\n" : "\nAll passed\n";
exit( $failures ? 1 : 0 );

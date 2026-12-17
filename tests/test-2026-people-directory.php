<?php
/**
 * Standalone test for /people/, the list of everyone with a profile (inc/people-directory.php):
 *
 *   - the list is ordered by relevance (founders, then finished profiles with a photo, then team, then experts), ties A to Z;
 *   - one person is one card: an expert linked to a team profile (user id) or sharing its URL is listed once,
 *     as the team profile; a user who is both expert and member is listed once, as the expert;
 *   - the module wires the route /people/ and the template, and the lists that are subsets of /people/
 *     (experts, researchers, members) are all merged in;
 *   - the card shows the kind of person and carries the kinds for the filter chips.
 *
 * Run with: php tests/test-2026-people-directory.php
 */
$root   = dirname( __DIR__ );
$design = $root . '/design/new-hero-2026-10';

$failures = 0;
function ok( $cond, $msg ) {
	global $failures;
	if ( $cond ) { echo "  PASS  $msg\n"; } else { echo "  FAIL  $msg\n"; $failures++; }
}

define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['__hooks'] = array();
function add_action( $h, $cb = null, $p = 10, $a = 1 ) { $GLOBALS['__hooks'][] = $h; }
function add_filter( $h, $cb = null, $p = 10, $a = 1 ) { $GLOBALS['__hooks'][] = $h; }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES ); }
function get_template_directory_uri() { return 'https://x/wp-content/themes/t'; }
require $design . '/wp/inc/people-directory.php';
require $design . '/wp/inc/experts/render.php';

echo "Merge\n";
$team = array(
	array( 'slug' => 'martien', 'name' => 'Martien', 'url' => 'https://x/people/martien/', 'kinds' => array( 'team', 'expert' ), 'user_id' => 5 ),
	array( 'slug' => 'frank', 'name' => 'Frank', 'url' => 'https://x/people/frank/', 'kinds' => array( 'team' ), 'user_id' => 0 ),
);
$others = array(
	array( 'name' => 'Zed', 'url' => 'https://x/experts/zed/', 'kinds' => array( 'expert', 'security' ), 'user_id' => 9 ),
	array( 'name' => 'Martien (account)', 'url' => 'https://x/experts/martien-x/', 'kinds' => array( 'expert' ), 'user_id' => 5 ), // linked to the team profile
	array( 'name' => 'abel', 'url' => 'https://x/security-researchers/abel/', 'kinds' => array( 'researcher', 'security' ), 'user_id' => 7 ),
	array( 'name' => 'Zed again', 'url' => 'https://x/in/zed/', 'kinds' => array( 'member' ), 'user_id' => 9 ), // same user as the expert
	array( 'name' => 'Mia', 'url' => 'https://x/in/mia/', 'kinds' => array( 'member' ), 'user_id' => 11 ),
	array( 'name' => 'Frank by url', 'url' => 'https://x/people/frank/', 'kinds' => array( 'member' ), 'user_id' => 12 ),
);
$merged = prospergenics_people_merge( $team, $others );
$names  = array_column( $merged, 'name' );
ok( array( 'Martien', 'Frank', 'Zed', 'abel', 'Mia' ) === $names, 'team and experts before the rest, the rest A to Z, nobody twice (' . implode( ', ', $names ) . ')' );
ok( 'https://x/experts/zed/' === $merged[2]['url'], 'a user who is expert and member is listed once, as the expert (the source of higher priority)' );
ok( array() === prospergenics_people_merge( array(), array() ), 'nothing in, nothing out' );
$rel = prospergenics_people_merge( array(
	array( 'slug' => 'a', 'name' => 'Ann', 'url' => 'https://x/people/a/', 'kinds' => array( 'team' ), 'role' => 'Community member', 'img' => '' ),
	array( 'slug' => 'b', 'name' => 'Bob', 'url' => 'https://x/people/b/', 'kinds' => array( 'team' ), 'role' => 'Community member', 'img' => 'b.webp' ),
	array( 'slug' => 'c', 'name' => 'Cy', 'url' => 'https://x/people/c/', 'kinds' => array( 'team' ), 'role' => 'Software Developer, Founder', 'img' => '' ),
), array() );
ok( array( 'Cy', 'Bob', 'Ann' ) === array_column( $rel, 'name' ), 'a founder first, then a profile with a photo, then the rest (' . implode( ', ', array_column( $rel, 'name' ) ) . ')' );

echo "Wiring\n";
ok( in_array( 'init', $GLOBALS['__hooks'], true ) && in_array( 'template_redirect', $GLOBALS['__hooks'], true ) && in_array( 'query_vars', $GLOBALS['__hooks'], true ) && in_array( 'posts_pre_query', $GLOBALS['__hooks'], true ), 'the module registers the route, the query var, the blog-query skip and the template' );
$src = file_get_contents( $design . '/wp/inc/people-directory.php' );
ok( false !== strpos( $src, "'^people/?\$'" ) || false !== strpos( $src, '^people/?$' ), 'the rewrite rule is ^people/?$' );
ok( false !== strpos( $src, 'prospergenics_experts_all()' ) && false !== strpos( $src, 'pgr_public_researchers()' ) && false !== strpos( $src, 'prospergenics_profiles_is_indexable' ), 'experts, researchers and public member profiles are merged in' );
ok( false !== strpos( $src, 'array( \'team\', \'expert\' )' ) && false === strpos( $src, "'members'" ), 'every team profile is listed (the old "members" flag no longer hides one)' );
$fn = file_get_contents( $design . '/wp/functions.php' );
ok( false !== strpos( $fn, "/inc/people-directory.php'" ), 'functions.php loads the module' );
$tpl = file_get_contents( $design . '/wp/pg-people.php' );
ok( false !== strpos( $tpl, 'prospergenics_people_all()' ) && false !== strpos( $tpl, 'ItemList' ) && false !== strpos( $tpl, 'id="pf-keyword"' ), 'the template lists everybody, with ItemList JSON-LD and a search box' );

echo "Card\n";
foreach ( array( 'pg-people.php', 'pg-experts.php', 'pg-expert-category.php' ) as $tpl ) {
	ok( false !== strpos( file_get_contents( __DIR__ . '/../wp-theme/prospergenics-2026/' . $tpl ), "home_url( '/security-researchers/' )" ), $tpl . ' links to the security researchers overview' );
}
$html = prospergenics_expert_card( array( 'url' => 'https://x/security-researchers/abel/', 'name' => 'Abel', 'role' => 'Researcher', 'slug' => 'abel', 'img' => '', 'pos' => 'center', 'expertises' => array( 'Web' ), 'quote' => '', 'kinds' => array( 'researcher', 'security' ), 'kind_label' => 'Security researcher' ) );
ok( false !== strpos( $html, 'data-kinds="researcher security"' ) && false !== strpos( $html, '<div class="pc-kind">Security researcher</div>' ), 'the card names the kind of person and carries the kinds for the filter' );
$plain = prospergenics_expert_card( array( 'url' => 'https://x/experts/x/', 'name' => 'X', 'role' => '', 'slug' => 'x', 'img' => '', 'pos' => 'center', 'expertises' => array() ) );
ok( false === strpos( $plain, 'data-kinds' ) && false === strpos( $plain, 'pc-kind' ), 'cards of the expert pages are unchanged' );

echo $failures ? "\n$failures FAILED\n" : "\nAll passed\n";
exit( $failures ? 1 : 0 );

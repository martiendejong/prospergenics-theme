<?php
/**
 * Standalone tests for partner organisations with administrator accounts (jw-9487).
 *
 *   - the pure helpers of inc/company-admins.php: administrator ids, details cleaning,
 *     "Title | description" lines, the review flag;
 *   - the files fit together: the module is loaded, the Company role cannot publish, the
 *     account menu asks for the administered profiles too, the template exists, the seed data
 *     is valid, CodeArmy is no longer a static page.
 *
 * Run with: php tests/test-9487-company-admins.php
 */
$root   = dirname( __DIR__ );
$design = $root . '/design/new-hero-2026-10';
$theme  = $root . '/wp-theme/prospergenics-2026';

$failures = 0;
function ok( $cond, $msg ) {
	global $failures;
	if ( $cond ) { echo "  PASS  $msg\n"; }
	else         { echo "  FAIL  $msg\n"; $failures++; }
}

// Minimal WordPress stand-ins, enough to load the module and run its pure helpers.
define( 'ABSPATH', __DIR__ );
function add_filter() {}
function add_action() {}
function sanitize_text_field( $s ) { return trim( preg_replace( '/\s+/', ' ', strip_tags( (string) $s ) ) ); }
function esc_url_raw( $u ) { return (string) $u; }
require $design . '/wp/inc/company-admins.php';

echo "Administrator ids\n";
ok( array( 3, 7 ) === pgc_clean_ids( array( '3', 7, '3', 0, -2, 'x' ) ), 'positive ids only, no duplicates, in order' );
ok( array() === pgc_clean_ids( '' ), 'nothing in, nothing out' );

echo "Organisation details\n";
$f = pgc_sanitize_fields( array(
	'tagline'    => '  Software <b>and</b> AI ',
	'location'   => 'Steenwijk',
	'website'    => 'javascript:alert(1)',
	'expertises' => "AI agents\nAI agents\n\n" . str_repeat( 'x', 80 ),
	'offerings'  => "Websites | Sites and shops\n | no title\nSupport",
	'people'     => 'boy, ../etc',
), array( 'people' => array( 'keep' ) ), false );
ok( 'Software and AI' === $f['tagline'], 'tags are stripped from the tagline' );
ok( '' === $f['website'], 'a website that is not http(s) is dropped' );
ok( 'https://codearmy.nl' === pgc_sanitize_fields( array( 'website' => 'https://codearmy.nl' ), array(), false )['website'], 'a https website is kept' );
ok( 2 === count( $f['expertises'] ) && 40 === mb_strlen( $f['expertises'][1] ), 'expertise: duplicates and empty lines go, 40 characters at most' );
ok( 2 === count( $f['offerings'] ) && 'Websites' === $f['offerings'][0]['title'] && 'Sites and shops' === $f['offerings'][0]['desc'] && '' === $f['offerings'][1]['desc'], 'offerings: "Title | description", a line without a title is skipped' );
ok( array( 'keep' ) === $f['people'], 'an administrator cannot change the people (only staff)' );
$staff = pgc_sanitize_fields( array( 'people' => 'boy, ../etc, boy' ), array(), true );
ok( array( 'boy', 'etc' ) === $staff['people'], 'staff set the people: slugs only, no duplicates' );
$many = pgc_parse_offerings( implode( "\n", array_map( function ( $i ) { return "T$i | d"; }, range( 1, 12 ) ) ) );
ok( 8 === count( $many ), 'at most 8 offerings' );
ok( "Websites | Sites and shops\nSupport" === pgc_offerings_to_text( $f['offerings'] ), 'offerings go back to the editor lines' );

echo "Review flag\n";
ok( true === pgc_flag_for_review( false, 'publish' ), 'a partner edit of a published page is flagged for staff' );
ok( false === pgc_flag_for_review( true, 'publish' ), 'a staff edit is not flagged' );
ok( false === pgc_flag_for_review( false, 'pending' ), 'a pending profile is reviewed anyway: no flag' );

echo "The files fit together\n";
$roles = file_get_contents( $design . '/wp/inc/platform-roles.php' );
ok( preg_match( "/PROSPERGENICS_ROLES_VERSION\s*=\s*'2'/", $roles ) === 1, 'roles version bumped so the Company role is rebuilt' );
preg_match( '/function prospergenics_roles_company_caps\(\) \{(.*?)\n\}/s', $roles, $m );
ok( isset( $m[1] ) && false === strpos( preg_replace( '#//.*#', '', $m[1] ), 'publish_pg_company_profiles' ), 'the Company role cannot publish: staff review a new profile' );
ok( false !== strpos( $roles, "apply_filters( 'prospergenics_company_profile_ids'" ), 'the account menu link also looks at the profiles an account administers' );
$fn = file_get_contents( $design . '/wp/functions.php' );
ok( false !== strpos( $fn, "inc/company-admins.php" ) && strpos( $fn, 'company-admins.php' ) > strpos( $fn, 'platform-roles.php' ), 'functions.php loads the module after the roles' );
$mod = file_get_contents( $design . '/wp/inc/company-admins.php' );
ok( false !== strpos( $mod, "current_user_can( 'edit_others_posts' )" ), 'staff means: may edit posts of other users (the Company role never has it)' );
ok( false !== strpos( $mod, "add_filter( 'user_has_cap'" ) && false !== strpos( $mod, "'editpost' !== " ), 'an administrator may save the organisation staff created: the edit-others capability, for that one request only (WordPress refuses otherwise, HTTP 500)' );
ok( file_exists( $design . '/wp/single-pg_company_profile.php' ), 'a template for /companies/<slug>/ exists' );
foreach ( array( 'single-pg_company_profile.php', 'inc/company-admins.php', 'inc/companies.json' ) as $f2 ) {
	ok( file_exists( $theme . '/' . $f2 ), "the built theme ships $f2" );
}
ok( ! is_dir( $design . '/companies' ), 'CodeArmy is no longer a static companies/ page (it would shadow the WordPress page)' );
$deploy = file_get_contents( $design . '/deploy-wp-theme-vimexx.py' );
ok( false === strpos( $deploy, 'deploy_companies' ) && false !== strpos( $deploy, 'def remove_static_companies' ), 'the deploy script no longer uploads static company pages and removes the old static one' );

$seed = json_decode( file_get_contents( $design . '/wp/inc/companies.json' ), true );
ok( is_array( $seed ) && ! empty( $seed['companies'] ), 'companies.json is valid and has organisations' );
$slugs = array_keys( json_decode( file_get_contents( $design . '/wp/inc/people.json' ), true )['people'] ); // keyed by slug
$bad   = array();
foreach ( $seed['companies'] as $c ) {
	foreach ( array( 'slug', 'name', 'story', 'tagline', 'location', 'website', 'expertises', 'offerings', 'people' ) as $k ) {
		if ( ! array_key_exists( $k, $c ) ) { $bad[] = $c['slug'] . ':' . $k; }
	}
	foreach ( $c['people'] as $p ) {
		if ( ! in_array( $p, $slugs, true ) ) { $bad[] = $c['slug'] . ' person ' . $p; }
	}
}
ok( ! $bad, 'every seed organisation has all fields and only existing people' . ( $bad ? ': ' . implode( ', ', $bad ) : '' ) );
// kinds: /companies/ is divided into Partners and other kinds; only staff choose it
$k_all = array( 'partner', 'member', 'other' );
ok( array_keys( pgc_kinds() ) === $k_all && 'partner' === pgc_default_fields()['kind'], 'the kinds are partner, member, other; partner is the default (CodeArmy keeps it without a database change)' );
ok( 'member' === pgc_sanitize_fields( array( 'kind' => 'member' ), array(), true )['kind'], 'staff can set the kind' );
ok( 'partner' === pgc_sanitize_fields( array( 'kind' => 'member' ), array(), false )['kind'], 'an administrator of the organisation cannot change its kind' );
ok( 'partner' === pgc_sanitize_fields( array( 'kind' => 'nonsense' ), array(), true )['kind'], 'an unknown kind falls back to partner' );
ok( file_exists( $design . '/wp/pg-companies.php' ) && file_exists( $design . '/wp/inc/companies-directory.php' ) && file_exists( $theme . '/pg-companies.php' ), 'the /companies/ list exists and is built into the theme' );
$dir_src = file_get_contents( $design . '/wp/inc/companies-directory.php' );
ok( false !== strpos( $dir_src, "'^companies/?\$'" ) || false !== strpos( $dir_src, '^companies/?$' ), 'the rewrite rule is ^companies/?$' );
ok( 'codearmy' === $seed['companies'][0]['slug'] && in_array( 'boy', $seed['companies'][0]['people'], true ), 'CodeArmy is seeded, with Boy Bakker as its person' );

echo $failures ? "\n$failures FAILED\n" : "\nAll assertions passed.\n";
exit( $failures ? 1 : 0 );

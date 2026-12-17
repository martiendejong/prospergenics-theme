<?php
/**
 * Standalone test for the 2026 theme routing fix (docs/AUDIT-2026-10.md, C1).
 *
 * Before this fix the theme's index.php redirected every request that wasn't the front page
 * to the homepage, so /trainings/, /contact/, /blog/, search, archives and every 404 became
 * soft-404s. This guards:
 *   - index.php no longer redirects, and the theme ships page.php, 404.php, header.php,
 *     footer.php and searchform.php so WordPress's template hierarchy can resolve them,
 *   - the build script no longer writes its own index.php/functions.php over wp/,
 *   - the redirect module (inc/redirects.php, rules in inc/redirects.txt) sends legacy URLs
 *     to their new homes with a 301, only when the request would 404; old member URLs only
 *     to a /people/ profile that exists,
 *   - the real redirects.txt has no duplicates, chains, loops or malformed targets, so the
 *     launch task's ~30 URLs are checked on every pull request once they are added.
 *
 * Run with: php tests/test-2026-routing.php
 */

$root  = dirname( __DIR__ );
$theme = $root . '/wp-theme/prospergenics-2026';

$failures = 0;
function ok( $cond, $msg ) {
	global $failures;
	if ( $cond ) { echo "  PASS  $msg\n"; }
	else         { echo "  FAIL  $msg\n"; $failures++; }
}

echo "Templates\n";
$index = file_get_contents( $theme . '/index.php' );
ok( false === strpos( $index, 'wp_safe_redirect' ) && false === strpos( $index, 'wp_redirect' ), 'index.php does not redirect' );
foreach ( array( 'page.php', '404.php', 'header.php', 'footer.php', 'searchform.php', 'single.php', 'functions.php' ) as $tpl ) {
	ok( file_exists( $theme . '/' . $tpl ), "$tpl exists" );
}
foreach ( array( 'page.php', '404.php', 'index.php', 'single.php' ) as $tpl ) {
	$src = file_get_contents( $theme . '/' . $tpl );
	ok( false !== strpos( $src, 'get_header()' ) && false !== strpos( $src, 'get_footer()' ), "$tpl uses the shared header and footer" );
}
$build = file_get_contents( $root . '/design/new-hero-2026-10/build-wp-theme.py' );
ok( false === strpos( $build, '"index.php"), "w"' ) && false === strpos( $build, '"functions.php"), "w"' ), 'build script does not overwrite index.php/functions.php' );

// ────────────────────── WP stubs for the redirect function ───────────────
define( 'ABSPATH', sys_get_temp_dir() . '/pg-routing-test-' . getmypid() . '/' );
@mkdir( ABSPATH . 'people/martien', 0777, true );
@mkdir( ABSPATH . 'people/diko', 0777, true );
@mkdir( ABSPATH . 'people/frank', 0777, true );
@mkdir( ABSPATH . 'people/lessy', 0777, true );
touch( ABSPATH . 'people/martien/index.html' );
touch( ABSPATH . 'people/diko/index.html' );
touch( ABSPATH . 'people/frank/index.html' );
touch( ABSPATH . 'people/lessy/index.html' );

function home_url( $path = '/' ) { return 'https://prospergenics.com' . $path; }
function add_action( ...$args ) {}
function add_filter( ...$args ) {}
function add_theme_support( ...$args ) {}
function remove_action( ...$args ) {}
function remove_filter( ...$args ) {}
// Under eval() __DIR__ is this tests/ folder, so point the module at the theme's real rules file.
function apply_filters( $hook, $value ) {
	if ( 'prospergenics_2026_person_redirects_file' === $hook ) {
		return $GLOBALS['theme'] . '/inc/person-redirects.txt';
	}
	if ( 'prospergenics_2026_legacy_pages_file' === $hook ) {
		return $GLOBALS['theme'] . '/inc/legacy-pages.txt';
	}
	return 'prospergenics_2026_redirects_file' === $hook ? $GLOBALS['theme'] . '/inc/redirects.txt' : $value;
}
function is_admin() { return false; }
$GLOBALS['_is_404']   = false;
$GLOBALS['_redirect'] = null;
function is_404() { return $GLOBALS['_is_404']; }
function wp_safe_redirect( $location, $status = 302 ) { $GLOBALS['_redirect'] = array( $location, $status ); }

ok( false !== strpos( file_get_contents( $theme . '/functions.php' ), "/inc/redirects.php'" ), 'functions.php loads the redirect module' );
// The hook ends in exit after a redirect; load the real module with that exit turned into a
// return so the test survives (the file-level ABSPATH guard is left alone).
$module = file_get_contents( $theme . '/inc/redirects.php' );
ok( 2 === substr_count( $module, "        exit;\n" ), 'both redirect hooks exit right after redirecting' );
ok( false !== strpos( $module, "add_action( 'template_redirect', 'prospergenics_2026_legacy_url_redirects', 1 );" ), 'legacy redirects run before core guesses a page for the 404' );
ok( false !== strpos( $module, "add_action( 'init', 'prospergenics_2026_person_redirects', 0 );" ), 'person redirects run on init, before plugins render' );
eval( '?>' . str_replace( "        exit;\n", "        return;\n", $module ) );

function route( $path, $is_404 = true ) {
	$_SERVER['REQUEST_URI'] = $path;
	$GLOBALS['_is_404']     = $is_404;
	$GLOBALS['_redirect']   = null;
	prospergenics_2026_legacy_url_redirects();
	return $GLOBALS['_redirect'];
}

echo "Legacy redirects\n";
$cases = array(
	'/kenya/'                     => 'https://prospergenics.com/about/',
	'/members/diko/'              => 'https://prospergenics.com/people/diko/',
	'/members/martien-de-jong/'   => 'https://prospergenics.com/people/martien/',
	'/team_member/frank-kobaai/'  => 'https://prospergenics.com/people/frank/',
	'/members/diko?ref=x'         => 'https://prospergenics.com/people/diko/',
);
foreach ( $cases as $from => $to ) {
	$r = route( $from );
	ok( $r && $r[0] === $to && 301 === $r[1], "$from -> 301 $to" );
}
ok( null === route( '/members/nobody/' ), 'unknown member still 404s (no redirect)' );
ok( null === route( '/some-missing-page/' ), 'unrelated 404 is left alone' );
ok( null === route( '/kenya/', false ), 'non-404 request is never redirected' );
ok( null === route( '/members/../wp-config/' ), 'path traversal does not match' );
ok( 'https://prospergenics.com/courses/' === route( '/programs/digital-technology/' )[0], 'old programme pages go to courses' );
ok( 'https://prospergenics.com/courses/' === route( '/Programs/' )[0], 'old programme archive goes to courses (case-insensitive)' );
ok( 'https://prospergenics.com/community/' === route( '/member-type/coach/' )[0], 'old member-type archives go to community' );

echo "Person redirects (always on)\n";
function person_route( $path, $method = 'GET' ) {
	$_SERVER['REQUEST_URI']    = $path;
	$_SERVER['REQUEST_METHOD'] = $method;
	$GLOBALS['_redirect']      = null;
	prospergenics_2026_person_redirects();
	return $GLOBALS['_redirect'];
}
$person_cases = array(
	'/members/lessy/'           => '/people/lessy/',  // jengo-listings answers 200 with an old copy
	'/members/martien-de-jong/' => '/people/martien/',
	'/team_member/martien-de-jong/' => '/people/martien/', // WordPress guessed a blog post
	'/lessy-2/'                 => '/people/lessy/',  // imported page from the old site
	'/lessy/'                   => '/people/lessy/',  // media attachment slug
	'/Members/Sofy'             => '/people/sophy/',
	'/our-team/'                => '/people/',
	'/members/'                 => '/people/',        // the old members list is the People list now (Dec 2026)
	'/members'                  => '/people/',
	// the legal names (19 Nov) as listing slugs; the old name slugs keep working
	'/members/finehas-lesiamon/' => '/people/lessy/',
	'/members/lesiamon-mpoe/'   => '/people/lessy/',
	'/members/frank-kobaai/'    => '/people/frank/',
	'/members/diko-mohammed/'   => '/people/diko/',
	'/members/diko-mohamed/'    => '/people/diko/',
);
foreach ( $person_cases as $from => $to ) {
	$r = person_route( $from );
	ok( $r && 'https://prospergenics.com' . $to === $r[0] && 301 === $r[1], "$from -> 301 $to" );
}
echo "Person URLs under /community/ and /experts/ (card #6519)\n";
// On production /community/martien-de-jong/ went to a blog post from 2025, /community/lessy/ and /experts/sandra/ were a 404
foreach ( array(
	'/community/martien-de-jong/' => '/people/martien/',
	'/community/lessy/'           => '/people/lessy/',
	'/community/Diko'             => '/people/diko/',
	'/community/sandra/'          => '/people/simitia/',
	'/community/lessy/feed/'      => '/people/lessy/',
	'/experts/martien-de-jong/'   => '/people/martien/',
	'/experts/sandra/'            => '/people/simitia/',
	'/experts/frank-kobaai/'      => '/people/frank/',
) as $from => $to ) {
	$r = person_route( $from );
	ok( $r && 'https://prospergenics.com' . $to === $r[0] && 301 === $r[1], "$from -> 301 $to" );
}
foreach ( array( '/community/', '/community/nobody/', '/experts/', '/experts/lessy/', '/experts/martien/', '/experts/category/security/' ) as $not ) {
	ok( null === person_route( $not ), "$not is not redirected (the stories page, an unknown name, an expert's own page)" );
}
ok( null === person_route( '/people/' ) && null === person_route( '/people' ), 'the People list itself is not redirected (it is a real page)' );

echo "Person URLs WordPress sent to a photo (card #7756)\n";
// On test WordPress read /team_member/lessy/ as the attachment "lessy" and /martien/feed/ was
// guessed to the attachment "martien", both ending on the photo in /wp-content/uploads/.
$photo_cases = array(
	'/team_member/lessy/'          => '/people/lessy/',   // as production does
	'/team_member/martien/'        => '/people/martien/',
	'/team_member/diko/'           => '/people/diko/',
	'/team_member/frank/'          => '/people/frank/',
	'/team_member/frank-kobaai/'   => '/people/frank/',   // the old slugs that differ, as before
	'/team_member/Lessy'           => '/people/lessy/',
	'/people/lessy/feed/'          => '/people/lessy/',
	'/martien/feed/'               => '/people/martien/',
	'/martien/feed/rss2/'          => '/people/martien/',
	'/lessy/embed/'                => '/people/lessy/',
	'/team_member/lessy/feed/'     => '/people/lessy/',
	'/members/lessy/feed/'         => '/people/lessy/',
	'/author/sandra/feed/'         => '/people/simitia/',
	'/people/martien-de-jong/feed/' => '/people/martien/',
);
foreach ( $photo_cases as $from => $to ) {
	$r = person_route( $from );
	ok( $r && 'https://prospergenics.com' . $to === $r[0] && 301 === $r[1], "$from -> 301 $to, in one hop, before WordPress reads it" );
}
foreach ( array( '/team_member/nobody/', '/team_member/', '/people/nobody/feed/', '/feed/', '/blog/feed/', '/articles/feed/', '/people/lessy/', '/people/lessy/photo/', '/martien-feed/' ) as $not ) {
	ok( null === person_route( $not ), "$not is left to WordPress" );
}
ok( false !== strpos( $module, 'prospergenics_2026_person_url_target( $request_path, prospergenics_2026_person_redirect_rules(), ABSPATH . \'people\' );' ), 'the init redirect uses it, after the exact rules' );

// What is left (a person URL no rule knows): WordPress' redirect to an uploaded file is dropped.
$prules = prospergenics_2026_person_redirect_rules();
$up     = '/wp-content/uploads';
$photo  = 'https://prospergenics.com/wp-content/uploads/2026/10/Lessy.jpeg';
foreach ( array( '/team_member/lessy-photo/', '/people/les/', '/members/x/feed/', '/author/nobody/', '/martien/photo/', '/lessy-2/feed/atom/' ) as $asked ) {
	ok( prospergenics_2026_person_upload_redirect( $photo, 'https://prospergenics.com' . $asked, $prules, $up ), "$asked -> an uploaded photo: dropped" );
}
ok( ! prospergenics_2026_person_upload_redirect( $photo, 'https://prospergenics.com/2026/10/team-day/lessy-photo/', $prules, $up ), 'a media URL under a post (not a person URL) still goes to its file' );
ok( ! prospergenics_2026_person_upload_redirect( $photo, 'https://prospergenics.com/?attachment_id=12', $prules, $up ), '?attachment_id= still goes to its file' );
ok( ! prospergenics_2026_person_upload_redirect( 'https://prospergenics.com/people/lessy/', 'https://prospergenics.com/team_member/lessy/', $prules, $up ), 'a person URL going to a page is not touched' );
ok( ! prospergenics_2026_person_upload_redirect( false, 'https://prospergenics.com/team_member/lessy/', $prules, $up ), 'no redirect stays no redirect' );
ok( ! prospergenics_2026_person_upload_redirect( $photo, 'https://prospergenics.com/team_member/lessy/', $prules, '' ), 'no uploads folder known: nothing is dropped' );
ok( prospergenics_2026_is_person_path( '/Martien/feed', $prules ) && prospergenics_2026_is_person_path( '/people/', $prules ) && ! prospergenics_2026_is_person_path( '/peoplex/', $prules ) && ! prospergenics_2026_is_person_path( '/', $prules ) && ! prospergenics_2026_is_person_path( '/blog/martien/', $prules ), 'person paths: the person sections and the one-part person rules, by their first part only' );
ok( (bool) preg_match( "#add_filter\\( 'redirect_canonical', function \\( \\\$redirect_url, \\\$requested_url \\) \\{\\s*\\\$uploads = wp_get_upload_dir\\(\\);.*?\\\$wp_query->set_404\\(\\);\\s*status_header\\( 404 \\);\\s*nocache_headers\\(\\);\\s*return false;\\s*\\}, 10, 2 \\);#s", $module ), 'hooked into redirect_canonical before the hop-saving filter (20); the request gets the 404 page instead' );
ok( null === person_route( '/people/lessy/' ), 'the approved profile is not redirected' );
ok( null === person_route( '/members/lessy/', 'POST' ), 'only GET and HEAD requests are redirected' );

echo "The real person-redirects.txt\n";
$person_text  = file_get_contents( $theme . '/inc/person-redirects.txt' );
$person_rules = prospergenics_2026_parse_redirects( $person_text );
ok( count( $person_rules ) >= 40, count( $person_rules ) . ' rules' );
$base_rules = prospergenics_2026_parse_redirects( file_get_contents( $theme . '/inc/redirects.txt' ) );
$legacy_text  = file_get_contents( $theme . '/inc/legacy-pages.txt' );
$legacy_rules = prospergenics_2026_parse_redirects( $legacy_text );
$problems   = prospergenics_2026_redirect_problems( array_merge( $base_rules, $person_rules, $legacy_rules ) );
ok( ! $problems, 'no chains, loops or malformed targets across the three rule files' . ( $problems ? ': ' . implode( '; ', $problems ) : '' ) );
$dupes = prospergenics_2026_redirect_duplicates( $person_text . "\n" . $legacy_text . "\n" . file_get_contents( $theme . '/inc/redirects.txt' ) );
ok( ! $dupes, 'no old path in two files or twice' . ( $dupes ? ': ' . implode( ', ', $dupes ) : '' ) );
$people_dir = $root . '/design/new-hero-2026-10/people';
foreach ( array_unique( $person_rules ) as $target ) {
	if ( preg_match( '#^/people/([a-z0-9-]+)/$#', $target, $m ) ) {
		ok( is_file( "$people_dir/{$m[1]}/index.html" ), "target $target is a published profile" );
	}
}

echo "Legacy pages still published in the database (cards #6488, #6520)\n";
// Every URL of both cards, with the target chosen for it. These pages answer 200 until someone
// unpublishes them, so the rules must work without a 404 (person_route() never sets one).
$legacy_cases = array(
	'/home-legacy/'        => '/',
	'/home/'               => '/',
	'/about-legacy/'       => '/about/',
	'/sample-page/'        => '/',
	'/colibri-wp/'         => '/',
	'/our-programs/'       => '/courses/',
	'/trainings/'          => '/courses/',
	'/knowledge-base/'     => '/articles/',
	'/kennisbank/'         => '/articles/',
	'/join-our-community/' => '/contact/',
	'/our-team/'           => '/people/',
	'/frank-2/'            => '/people/frank/',
	'/lessy-2/'            => '/people/lessy/',
	'/diko-2/'             => '/people/diko/',
	'/martien-2/'          => '/people/martien/',
	'/sandra-2/'           => '/people/simitia/',
);
foreach ( $legacy_cases as $from => $to ) {
	$r = person_route( $from );
	ok( $r && 'https://prospergenics.com' . $to === $r[0] && 301 === $r[1], "$from -> 301 $to (also while the page is published)" );
	ok( null === person_route( $to ), "$to is not redirected again (one hop)" );
}
// /blog/ lists every post (page-blog.php); sending it to /articles/, which is empty, hid them all (17 Dec 2026)
foreach ( array( '/', '/about/', '/courses/', '/articles/', '/blog/', '/blog/page/2/', '/people/', '/join/', '/register/', '/contact/', '/cookie-policy/', '/privacy-policy/', '/privacy-policy-2/', '/claude-code-cursor-coaching/', '/entrepreneurship-support/' ) as $live ) {
	ok( null === person_route( $live ), "live page $live is not redirected" );
}
ok( false !== strpos( $module, 'prospergenics_2026_legacy_page_rules() );' ), 'the init redirect reads legacy-pages.txt too' );
// WordPress' canonical redirect / 404 guess landing on a redirected page.
$sets = array( $person_rules, $legacy_rules );
ok( 'https://prospergenics.com/' === prospergenics_2026_canonical_redirect_target( 'https://prospergenics.com/home-legacy/', 'https://prospergenics.com/home', $sets ), 'a guess that lands on a legacy page goes to its target in one hop' );
ok( false === prospergenics_2026_canonical_redirect_target( 'https://prospergenics.com/home-legacy/', 'https://prospergenics.com/', $sets ), 'a guess that would come back to the asked URL (/) is dropped: no loop' );
ok( 'https://prospergenics.com/about/' === prospergenics_2026_canonical_redirect_target( 'https://prospergenics.com/about/', 'https://prospergenics.com/about', $sets ), 'an ordinary canonical redirect is left alone' );
ok( false === prospergenics_2026_canonical_redirect_target( false, 'https://prospergenics.com/x/', $sets ), 'no redirect stays no redirect' );
ok( false !== strpos( $module, "add_filter( 'redirect_canonical'," ), 'the guard is hooked into redirect_canonical' );

echo "Production's indexed person URLs (card #6521)\n";
$indexed = 0;
foreach ( preg_split( '/\R/', file_get_contents( $root . '/tests/fixtures/production-person-urls.txt' ) ) as $line ) {
	$line = trim( preg_replace( '/#.*$/', '', $line ) );
	if ( '' === $line ) {
		continue;
	}
	list( $old, $want ) = preg_split( '/\s+/', $line );
	$indexed++;
	$r = person_route( $old );
	ok( $r && 'https://prospergenics.com' . $want === $r[0] && 301 === $r[1], "$old -> 301 $want" );
	// One hop: the target itself is never redirected again, and it is a page that exists.
	ok( null === person_route( $want ) && ( '/people/' === $want || is_file( $root . '/design/new-hero-2026-10' . $want . 'index.html' ) ), "$want is a final page" );
	ok( false === strpos( (string) ( $r ? $r[0] : '' ), '/wp-content/' ), "$old does not end at an uploaded file" );
}
ok( 26 === $indexed, "all 26 indexed person URLs checked ($indexed)" );

echo "Rule matching\n";
$rules = prospergenics_2026_parse_redirects( "# comment\nold-page   /new-page/   # trailing comment\nshop/*   /tools/\nshop/special/*  /services/\nshop/item  /partners/\nout  https://example.org/x\n\n" );
ok( 5 === count( $rules ), 'parser reads 5 rules and skips comments and blank lines' );
ok( '/new-page/' === prospergenics_2026_match_redirect( '/Old-Page', $rules ), 'exact rule, any case and slashes' );
ok( '/partners/' === prospergenics_2026_match_redirect( '/shop/item/', $rules ), 'exact rule wins over a wildcard' );
ok( '/services/' === prospergenics_2026_match_redirect( '/shop/special/thing', $rules ), 'longest wildcard wins' );
ok( '/tools/' === prospergenics_2026_match_redirect( '/shop/other', $rules ), 'wildcard matches everything under it' );
ok( null === prospergenics_2026_match_redirect( '/shopping', $rules ), 'wildcard does not match a longer sibling name' );
ok( null === prospergenics_2026_match_redirect( '/shop', $rules ), 'shop/* alone does not match shop itself' );

echo "Rule checks\n";
ok( array() === prospergenics_2026_redirect_problems( $rules ), 'valid rules report no problems' );
$bad = prospergenics_2026_redirect_problems( array( 'a' => '/b/', 'b' => '/c/', 'loop' => '/loop/', 'x' => 'no-slash' ) );
ok( 3 === count( $bad ), 'chain, self-redirect and malformed target are all reported (' . implode( '; ', $bad ) . ')' );
ok( array( 'dup' ) === prospergenics_2026_redirect_duplicates( "dup /a/\nother /b/\nDUP/ /c/" ), 'duplicate old paths are reported' );

echo "The real redirects.txt\n";
$real_text  = file_get_contents( $theme . '/inc/redirects.txt' );
$real_rules = prospergenics_2026_parse_redirects( $real_text );
ok( count( $real_rules ) >= 4, count( $real_rules ) . ' rules' );
$problems = prospergenics_2026_redirect_problems( $real_rules );
ok( ! $problems, 'no chains, loops or malformed targets' . ( $problems ? ': ' . implode( '; ', $problems ) : '' ) );
$dupes = prospergenics_2026_redirect_duplicates( $real_text );
ok( ! $dupes, 'no duplicate old paths' . ( $dupes ? ': ' . implode( ', ', $dupes ) : '' ) );
foreach ( $real_rules as $source => $target ) {
	ok( ! in_array( rtrim( $source, '/*' ), array( '', 'wp-admin', 'wp-login.php', 'wp-json', 'people', 'contact', 'about' ), true ), "rule \"$source\" does not shadow a core or live path" );
}

array_map( 'unlink', glob( ABSPATH . 'people/*/index.html' ) );

echo $failures ? "\n$failures FAILED\n" : "\nAll assertions passed.\n";
exit( $failures ? 1 : 0 );

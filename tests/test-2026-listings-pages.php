<?php
/**
 * Standalone test for the extra jengo-listings steps (inc/listings-pages.php), on the saved plugin
 * pages in tests/fixtures/jengo-listings/:
 *
 *   - card pictures (#6538): a directory card without an image (<div class="dc-initial">J</div>)
 *     gets the branded pattern of the /courses/ cards instead, one of three textures by slug
 *     (the same pick as the courses and /members/ cards); a card with an image, the "Active" pill
 *     and the rest of the card stay; through the takeover's page filter; the styles are in
 *     site-chrome.css, so they come with the takeover; other shapes are left alone;
 *   - fonts (#7231): the plugin's Google Fonts stylesheet and preconnects leave the <head>, the
 *     theme's fonts.css takes the stylesheet's place (once); the plugin's listings.css (fixture),
 *     which @imports them again, is printed inline without that @import (only that handle, only
 *     a .css file inside the plugins folder); the body, other shapes and pages
 *     without Google Fonts are untouched; the whole-page buffer (init) acts only on a listings page,
 *     only on a page that went out in one piece, and not on POSTs;
 *   - one <title> and sharing tags (#7233): /vacancies/ (fixture: its <head> as test sent it) loses
 *     the bare <title>ProsperGenics</title>; list and item pages get og:title, og:description,
 *     twitter:title and twitter:description from their own <title> and description, after og:url,
 *     never twice, escaped; unclear shapes get nothing; /about/ has og:url.
 *   - instructors (#6524): a name inc/people.json knows (full name or the short name it lists, any
 *     case, the whole name only, one person only) becomes a link to /people/<slug>/, escaped; any
 *     other name stays text. On the plugin's course page (fixture course-detail-instructor.html)
 *     the "Course details" row and the 👤 badge link, on its lessons page the badge; unknown names,
 *     markup and other pages stay as they were; through the takeover on /courses/ pages only; the
 *     listings course cards on /courses/ link their byline the same way; the styles.
 *
 * Run with: php tests/test-2026-listings-pages.php
 */

$root    = dirname( __DIR__ );
$theme   = $root . '/wp-theme/prospergenics-2026';
$design  = $root . '/design/new-hero-2026-10';
$fixture = __DIR__ . '/fixtures/jengo-listings';

$failures = 0;
function ok( $cond, $msg ) {
	global $failures;
	if ( $cond ) { echo "  PASS  $msg\n"; }
	else         { echo "  FAIL  $msg\n"; $failures++; }
}

// ───────────────────── WP stubs ─────────────────────
const TEST_HOME = 'https://test.prospergenics.com';
define( 'ABSPATH', __DIR__ . '/' );
$GLOBALS['__hooks'] = array();
function home_url( $path = '' ) { return TEST_HOME . '/' . ltrim( (string) $path, '/' ); }
function get_template_directory_uri() { return TEST_HOME . '/wp-content/themes/prospergenics-2026'; }
function esc_url( $u ) { return htmlspecialchars( (string) $u, ENT_QUOTES ); }
function esc_html( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function esc_attr( $t ) { return htmlspecialchars( (string) $t, ENT_QUOTES ); }
function trailingslashit( $s ) { return rtrim( $s, '/' ) . '/'; }
function untrailingslashit( $s ) { return rtrim( $s, '/' ); }
function wp_unslash( $v ) { return $v; }
function wp_strip_all_tags( $s ) { return strip_tags( $s ); }
function add_query_arg( $key, $value = null, $url = null ) { return $url . ( false === strpos( $url, '?' ) ? '?' : '&' ) . $key . '=' . $value; }
function apply_filters( $tag, $value, ...$args ) {
	foreach ( isset( $GLOBALS['__hooks'][ $tag ] ) ? $GLOBALS['__hooks'][ $tag ] : array() as $cb ) { $value = $cb( $value, ...$args ); }
	return $value;
}
function add_action( $tag, $cb, $prio = 10, $args = 1 ) { $GLOBALS['__hooks'][ $tag ][] = $cb; }
function add_filter( $tag, $cb, $prio = 10, $args = 1 ) { $GLOBALS['__hooks'][ $tag ][] = $cb; }
function is_user_logged_in() { return false; }
function wp_style_is( $h, $s ) { return false; }
function wp_script_is( $h, $s ) { return false; }

require $theme . '/inc/site-chrome.php';
require $theme . '/inc/listings-pages.php';

$chrome = array( 'header' => '<header class="site-header">HEADER</header>', 'footer' => '<footer class="site-footer">FOOTER</footer>', 'css' => '.x{}', 'script' => '<script>/*menu*/</script>' );
function variant( $slug ) { return abs( crc32( $slug ) ) % 3 + 1; }
function cards( $html ) {
	preg_match_all( '#<a class="dir-card" href="[^"]*/([a-z0-9-]+)/">\s*<div class="dc-thumb">(.*?)</div>\s*<div class="dc-body">#s', $html, $m, PREG_SET_ORDER );
	return $m;
}

echo "Card pictures: the branded pattern, no letter tiles (#6538)\n";
$services = file_get_contents( $fixture . '/services.html' );
$before   = cards( $services );
ok( count( $before ) >= 3 && count( $before ) === substr_count( $services, '<div class="dc-initial">' ), 'fixture: /services/ as the plugin makes it, ' . count( $before ) . ' cards with a letter tile' );
$out   = prospergenics_2026_listings_card_patterns( $services );
$after = cards( $out );
$all   = count( $after ) === count( $before );
foreach ( $after as $c ) {
	$all = $all && '<span class="pg-pattern pg-pattern--' . variant( $c[1] ) . '" aria-hidden="true"></span>' === trim( $c[2] );
}
ok( $all && false === strpos( $out, '<div class="dc-initial">' ), 'every card: the pattern (texture by slug, aria-hidden) and no letter' );
$thumbless = function ( $h ) { return preg_replace( '#<div class="dc-thumb">.*?</div>\s*(?=<div class="dc-body">)#s', '', $h ); };
ok( $thumbless( $out ) === $thumbless( $services ), 'everything outside the card pictures (titles, tags, links, the page) stays byte for byte' );
ok( prospergenics_2026_listings_card_patterns( $out ) === $out, 'running it twice changes nothing' );
$picks = array_map( 'variant', array( 'jengo', 'coachos', 'jengowork', 'research', 'provenance', 'mayiani', 'lou', 'farid' ) );
ok( array( 1, 2, 3 ) === array_values( array_intersect( array( 1, 2, 3 ), $picks ) ), 'all three textures are in use across the real slugs' );
ok( variant( 'coachos' ) === prospergenics_2026_pattern_variant( 'coachos' ) && ( abs( crc32( 'html' ) ) % 3 + 1 ) === prospergenics_2026_pattern_variant( 'html' ), 'the same pick as the /courses/ listings cards (crc32 of the slug)' );

// A partner card: the "Active" pill stays, on top of the pattern.
$partner = '<div class="dir-grid">' . "\n" . '<a class="dir-card" href="' . TEST_HOME . '/partners/bugatti-insights/">' . "\n"
	. '        <div class="dc-thumb">' . "\n" . '          <span class="dc-status">Active</span>                      <div class="dc-initial">B</div>' . "\n" . '                  </div>' . "\n"
	. '        <div class="dc-body"><div class="dc-title">Bugatti Insights</div></div>' . "\n" . '      </a></div>';
$p = prospergenics_2026_listings_card_patterns( $partner );
ok( false !== strpos( $p, '<div class="dc-thumb">' . "\n" . '          <span class="dc-status">Active</span><span class="pg-pattern pg-pattern--' . variant( 'bugatti-insights' ) . '" aria-hidden="true"></span></div>' ) && false === strpos( $p, 'dc-initial' ), 'a partner card keeps its "Active" pill, the letter becomes the pattern' );

// A card with an image (the theme's /members/ cards) or of another shape stays exactly as it is.
$img = str_replace( '<div class="dc-initial">B</div>', '<img src="x.webp" alt="Bugatti" /> <div class="dc-initial">B</div>', $partner );
ok( $img === prospergenics_2026_listings_card_patterns( $img ), 'a card with an image: untouched' );
$two = str_replace( '<div class="dc-initial">B</div>', '<div class="dc-initial">B</div><div class="dc-initial">I</div>', $partner );
ok( $two === prospergenics_2026_listings_card_patterns( $two ), 'two letters in one thumb (unknown shape): untouched' );
$other = str_replace( 'class="dc-thumb"', 'class="dc-thumbnail"', $partner );
ok( $other === prospergenics_2026_listings_card_patterns( $other ), 'another card markup: untouched' );
$changed = array();
foreach ( array( 'tool-detail', 'service-detail', 'member-detail', 'course-detail', 'course-learn' ) as $f ) {
	$h = file_get_contents( "$fixture/$f.html" );
	if ( prospergenics_2026_listings_card_patterns( $h ) !== $h ) {
		$changed[] = $f;
	}
}
ok( ! $changed, 'the detail, course and lesson pages (no directory cards): untouched' . ( $changed ? ': ' . implode( ', ', $changed ) : '' ) );

// Through the takeover, after the theme's own /members/ and /services/ rebuilds.
$page = prospergenics_2026_listings_takeover( $services, '/services/', $chrome );
ok( false === strpos( $page, 'dc-initial">' ) && substr_count( $page, '<span class="pg-pattern pg-pattern--' ) === count( $before ) && false !== strpos( $page, 'HEADER' ), 'in the takeover (page filter): /services/ as the plugin makes it has no letter tile left' );
$members = prospergenics_2026_listings_takeover( file_get_contents( $fixture . '/members.html' ), '/members/', $chrome );
ok( false === strpos( $members, 'dc-initial">' ), 'and /members/ as the plugin makes it neither' );

// The styles: in the CSS the takeover prints on every listings page (and every other page type).
$css = file_get_contents( $design . '/wp/inc/site-chrome/site-chrome.css' );
$src = file_get_contents( $design . '/assets/platform/courses.css' );
ok( false !== strpos( $css, '.pg-pattern { display: block; width: 100%; height: 100%; min-height: 120px; background-color: #0f3d28;' ) && 3 === preg_match_all( '#\.pg-pattern--[123] \{ --pg-texture: #', $css ), 'site-chrome.css has the pattern and its three textures' );
preg_match( "#url\(\"data:image/svg\+xml,[^\"]+\"\)#", $src, $sprout );
ok( $sprout && false !== strpos( $css, $sprout[0] ), 'the same sprout as the /courses/ cards (courses.css)' );
ok( false !== strpos( $css, '.dc-thumb > .pg-pattern' ) && false !== strpos( $css, '.dc-thumb > .dc-status { z-index: 1; }' ), 'it fills the card thumb, with the status pill on top' );
ok( false === strpos( $css, 'var(--green' ) || false === strpos( substr( $css, strpos( $css, '.pg-pattern {' ) ), 'var(--green' ), 'literal colours (the plugin pages define their own --green-* tokens)' );
ok( false !== strpos( file_get_contents( $theme . '/functions.php' ), "require get_template_directory() . '/inc/listings-pages.php';" ), 'functions.php loads inc/listings-pages.php' );

echo "Self-hosted fonts on the listings pages (#7231)\n";
$fonts   = TEST_HOME . '/wp-content/themes/prospergenics-2026/assets/fonts/fonts.css';
$ours    = '<link rel="stylesheet" href="' . $fonts . '" />';
$google  = '#fonts\.(?:googleapis|gstatic)\.com#';
$pages   = array();
foreach ( array( 'members', 'services', 'tool-detail', 'service-detail', 'member-detail' ) as $f ) {
	$pages[ $f ] = file_get_contents( "$fixture/$f.html" );
}
$all = true;
foreach ( $pages as $f => $h ) {
	$o   = prospergenics_2026_listings_self_host_fonts( $h, $fonts );
	$at  = strpos( $o, $ours );
	$ok  = 3 === preg_match_all( '#<link\b[^>]*fonts\.(?:googleapis|gstatic)\.com#', $h ) // the plugin's preconnect x2 + stylesheet
		&& ! preg_match( $google, $o )
		&& 1 === substr_count( $o, $ours )
		&& false !== $at && $at < strpos( $o, '<style>' ) && $at < stripos( $o, '</head>' )
		&& str_replace( $ours . "\n", '', $o ) === preg_replace( '#<link\b[^>]*fonts\.(?:googleapis|gstatic)\.com[^>]*>\n#', '', $h );
	if ( ! $ok ) {
		ok( false, "$f.html: Google Fonts out, fonts.css in" );
	}
	$all = $all && $ok;
}
ok( $all, 'members, services, tool, service and member pages: the 2 preconnects and the Google stylesheet go, fonts.css comes where the stylesheet was (before the plugin\'s own <style>), nothing else changes' );
ok( prospergenics_2026_listings_self_host_fonts( prospergenics_2026_listings_self_host_fonts( $pages['members'], $fonts ), $fonts ) === prospergenics_2026_listings_self_host_fonts( $pages['members'], $fonts ), 'running it twice changes nothing' );
// /vacancies/: the plugin's template links the theme's fonts.css itself; it is not added twice.
$vac = str_replace( '<link rel="preconnect" href="https://fonts.googleapis.com" />', $ours . "\n" . '<link rel="preconnect" href="https://fonts.googleapis.com" />', $pages['members'] );
$o   = prospergenics_2026_listings_self_host_fonts( $vac, $fonts );
ok( 1 === substr_count( $o, 'fonts/fonts.css' ) && ! preg_match( $google, $o ), 'fonts.css already linked (as on /vacancies/): Google out, fonts.css not added twice' );
$attrs = "<!DOCTYPE html><html><head>\n<link href='https://fonts.googleapis.com/css2?family=Sora&display=swap' rel='stylesheet'>\n<LINK rel=preconnect href=\"https://fonts.gstatic.com\" crossorigin>\n<style>x</style></head><body></body></html>";
$o = prospergenics_2026_listings_self_host_fonts( $attrs, $fonts );
ok( ! preg_match( $google, $o ) && false !== strpos( $o, "<head>\n" . $ours . "\n<style>" ), 'single quotes, attribute order, upper case: handled' );
$body = str_replace( '</body>', '<pre>&lt;link href="https://fonts.googleapis.com/css2?family=Lato" rel="stylesheet"&gt;</pre><link href="https://fonts.googleapis.com/css2?family=Lato" rel="stylesheet"></body>', $pages['members'] );
$o    = prospergenics_2026_listings_self_host_fonts( $body, $fonts );
ok( 2 === preg_match_all( '#fonts\.googleapis\.com/css2\?family=Lato#', $o ) && 1 === substr_count( $o, $ours ), 'only the <head> is touched: a lesson example in the body stays' );
$pre = "<!DOCTYPE html><html><head>\n<link rel=\"preconnect\" href=\"https://fonts.googleapis.com\" />\n</head><body></body></html>";
ok( $pre === prospergenics_2026_listings_self_host_fonts( $pre, $fonts ), 'preconnects without the stylesheet (another shape): untouched' );
$nohead = "<div>\n<link href=\"https://fonts.googleapis.com/css2?family=Sora\" rel=\"stylesheet\" />\n</div>";
ok( $nohead === prospergenics_2026_listings_self_host_fonts( $nohead, $fonts ), 'no <head>: untouched' );
ok( $pages['members'] === prospergenics_2026_listings_self_host_fonts( $pages['members'], '' ), 'no fonts.css URL: untouched' );
$theme_page = "<!DOCTYPE html><html><head>\n" . $ours . "\n</head><body></body></html>";
ok( $theme_page === prospergenics_2026_listings_self_host_fonts( $theme_page, $fonts ), 'a page without Google Fonts: untouched' );

// The whole-page buffer: on init for front-end GETs; it only acts once wp_head found a listings page.
function is_admin() { return false; }
function wp_doing_ajax() { return false; }
function wp_doing_cron() { return false; }
function is_feed() { return false; }
function did_action( $a ) { return isset( $GLOBALS['__did'][ $a ] ) ? $GLOBALS['__did'][ $a ] : 0; }
$init = $GLOBALS['__hooks']['init'];
$head = $GLOBALS['__hooks']['wp_head'];
$buffer = end( $init );
$flag   = end( $head );
function through_buffer( $buffer, $before_flush, $html ) {
	ob_start();
	$level = ob_get_level();
	$buffer();
	$opened = ob_get_level() === $level + 1;
	echo $html;
	$before_flush();
	if ( $opened ) {
		ob_end_flush();
	}
	return array( $opened, ob_get_clean() );
}
$_SERVER['REQUEST_METHOD'] = 'GET';
$GLOBALS['__hooks']['prospergenics_2026_listings_takeover'] = array( function () { return true; } );
list( $opened, $o ) = through_buffer( $buffer, $flag, $pages['members'] );
ok( $opened && ! preg_match( $google, $o ) && 1 === substr_count( $o, $ours ), 'a listings page: the whole-page buffer self-hosts the fonts' );
$GLOBALS['__hooks']['prospergenics_2026_listings_takeover'] = array( function () { return false; } );
list( $opened, $o ) = through_buffer( $buffer, $flag, $pages['members'] );
ok( $opened && $o === $pages['members'], 'not a listings page (wp_head says so): the page goes out as it was' );
$GLOBALS['__hooks']['prospergenics_2026_listings_takeover'] = array( function () { return true; } );
$GLOBALS['__did']['get_header'] = 1;
list( $opened, $o ) = through_buffer( $buffer, $flag, $pages['members'] );
ok( $opened && ! preg_match( $google, $o ) && 1 === substr_count( $o, $ours ), 'a listings page that used get_header() (vacancies/detail template): the buffer still self-hosts fonts' );
$GLOBALS['__did']['get_header'] = 0;
list( $opened, $o ) = through_buffer( $buffer, function () {}, $pages['members'] );
ok( $o === $pages['members'], 'wp_head never ran (a redirect, a file): untouched' );
list( $opened, $o ) = through_buffer( $buffer, function () use ( $flag ) { $flag(); ob_flush(); }, $pages['members'] );
ok( $o === $pages['members'], 'flushed in parts (someone called ob_flush): goes out as it was' );
$_SERVER['REQUEST_METHOD'] = 'POST';
list( $opened, $o ) = through_buffer( $buffer, $flag, $pages['members'] );
ok( ! $opened && $o === $pages['members'], 'a POST: no buffer at all' );
$_SERVER['REQUEST_METHOD'] = 'GET';

// The plugin's own stylesheet @imports the same Google Fonts (fixture: listings.css as test served it).
$plugin_css = file_get_contents( "$fixture/listings.css" );
ok( 1 === preg_match_all( '#@import url\(\'https://fonts\.googleapis\.com/css2\?family=Sora[^\']*\'\);#', $plugin_css ), 'fixture: listings.css @imports Sora and Inter from Google' );
$clean = prospergenics_2026_listings_css_without_google( $plugin_css );
ok( ! preg_match( $google, $clean ) && $clean === preg_replace( '#@import url\(\'https://fonts[^\n]*\n#', '', $plugin_css ) && false !== strpos( $clean, '.jengo-listings-page' ), 'the @import line goes, every rule stays' );
foreach ( array( '@import "https://fonts.googleapis.com/css?family=Lato";', "@import url(https://fonts.googleapis.com/css2?family=A;B) screen;", '@IMPORT url( "https://fonts.googleapis.com/x" );' ) as $v ) {
	ok( "a{}\n" === prospergenics_2026_listings_css_without_google( $v . "\na{}\n" ), "and the other ways to write it: $v" );
}
ok( "@import url('/x.css');\na{}" === prospergenics_2026_listings_css_without_google( "@import url('/x.css');\na{}" ), 'another @import stays' );
$link   = "<link rel='stylesheet' id='jengo-listings-css' href='" . TEST_HOME . "/wp-content/plugins/jengo-listings/assets/listings.css?ver=1.5.0' media='all' />\n";
$href   = TEST_HOME . '/wp-content/plugins/jengo-listings/assets/listings.css?ver=1.5.0';
$inline = prospergenics_2026_listings_inline_style( $link, $plugin_css, $href, 'jengo-listings-css' );
ok( 0 === strpos( $inline, '<style id="jengo-listings-css">' . "\n" ) && false !== strpos( $inline, '.jengo-listings-page' ) && ! preg_match( $google, $inline ) && "</style>\n" === substr( $inline, -9 ), 'the <link> becomes an inline <style id="jengo-listings-css"> without the @import, in the same place' );
ok( $link === prospergenics_2026_listings_inline_style( $link, $clean, $href, 'jengo-listings-css' ), 'a stylesheet without the Google @import (a plugin update): its <link> stays' );
ok( $link === prospergenics_2026_listings_inline_style( $link, '', $href, 'jengo-listings-css' ), 'a stylesheet that could not be read: its <link> stays' );
$rel = prospergenics_2026_listings_inline_style( $link, "@import url('https://fonts.googleapis.com/css2?family=Sora');\n.a{background:url('../img/a.png')}.b{background:url(data:image/png;base64,xx)}.c{background:url(/x.png)}.d{background:url(https://cdn/x.png)}", $href, 'jengo-listings-css', 'screen' );
ok( false !== strpos( $rel, "url('" . TEST_HOME . "/wp-content/plugins/jengo-listings/assets/../img/a.png')" ) && false !== strpos( $rel, 'url(data:image/png;base64,xx)' ) && false !== strpos( $rel, 'url(/x.png)' ) && false !== strpos( $rel, 'url(https://cdn/x.png)' ) && 0 === strpos( $rel, '<style id="jengo-listings-css" media="screen">' ), 'relative url()s point at the plugin\'s folder; data:, root and absolute ones stay; the media attribute comes along' );
$evil = prospergenics_2026_listings_inline_style( $link, "@import url('https://fonts.googleapis.com/x');\n.a{content:'</style><script>alert(1)</script>'}", $href, 'jengo-listings-css' );
ok( 1 === substr_count( strtolower( $evil ), '</style' ) && "</style>\n" === substr( $evil, -9 ), 'a "</style" inside the CSS cannot close the element early' );
// Which file: only a .css file inside the plugins folder.
define( 'WP_PLUGIN_DIR', sys_get_temp_dir() . '/pg-listings-test-' . getmypid() . '/plugins' );
@mkdir( WP_PLUGIN_DIR . '/jengo-listings/assets', 0777, true );
file_put_contents( WP_PLUGIN_DIR . '/jengo-listings/assets/listings.css', $plugin_css );
file_put_contents( dirname( WP_PLUGIN_DIR ) . '/secret.css', 'x' );
function plugins_url() { return TEST_HOME . '/wp-content/plugins'; }
function set_url_scheme( $u, $s ) { return preg_replace( '#^https?://#', $s . '://', (string) $u ); }
ok( realpath( WP_PLUGIN_DIR . '/jengo-listings/assets/listings.css' ) === prospergenics_2026_listings_plugin_file( $href ) && prospergenics_2026_listings_plugin_file( str_replace( 'https://', 'http://', $href ) ) === prospergenics_2026_listings_plugin_file( $href ), 'the plugin\'s stylesheet URL (http or https, with ?ver=) maps to its file' );
ok( '' === prospergenics_2026_listings_plugin_file( TEST_HOME . '/wp-content/plugins/../secret.css' ) && '' === prospergenics_2026_listings_plugin_file( TEST_HOME . '/wp-content/plugins/jengo-listings/assets/../../../secret.css' ) && '' === prospergenics_2026_listings_plugin_file( TEST_HOME . '/wp-content/plugins/jengo-listings/listings.php' ) && '' === prospergenics_2026_listings_plugin_file( 'https://evil.example/wp-content/plugins/jengo-listings/assets/listings.css' ) && '' === prospergenics_2026_listings_plugin_file( TEST_HOME . '/wp-content/plugins/jengo-listings/assets/missing.css' ), 'nothing outside the plugins folder, no other host, no .php, no missing file' );
$tag_filter = end( $GLOBALS['__hooks']['style_loader_tag'] );
ok( false !== strpos( $tag_filter( $link, 'jengo-listings', $href, 'all' ), '<style id="jengo-listings-css">' ) && $link === $tag_filter( $link, 'other-plugin', $href, 'all' ), 'style_loader_tag: only the jengo-listings handle is printed inline' );
unlink( WP_PLUGIN_DIR . '/jengo-listings/assets/listings.css' );
ok( $link === $tag_filter( $link, 'jengo-listings', $href, 'all' ), 'and its <link> stays when the file is not there' );
@unlink( dirname( WP_PLUGIN_DIR ) . '/secret.css' );
@rmdir( WP_PLUGIN_DIR . '/jengo-listings/assets' );
@rmdir( WP_PLUGIN_DIR . '/jengo-listings' );
@rmdir( WP_PLUGIN_DIR );
@rmdir( dirname( WP_PLUGIN_DIR ) );

echo "One <title> and the sharing tags (#7233)\n";
function metas( $html ) {
	$end = stripos( $html, '</head>' );
	preg_match_all( '#<meta\s+(?:property|name)="([^"]+)"\s+content="([^"]*)"#', substr( $html, 0, $end ), $m, PREG_SET_ORDER );
	$out = array();
	foreach ( $m as $t ) { $out[ $t[1] ][] = html_entity_decode( $t[2], ENT_QUOTES, 'UTF-8' ); }
	return $out;
}
$vac = file_get_contents( "$fixture/vacancies-head.html" );
ok( 2 === substr_count( $vac, '<title' ) && false !== strpos( $vac, "<title>ProsperGenics</title>\n" ) && false !== strpos( $vac, '<title>Vacancies</title>' ), 'fixture: /vacancies/ as test sent it, two <title>s, the bare site name first' );
$one = prospergenics_2026_listings_one_title( $vac );
ok( 1 === substr_count( $one, '<title' ) && false !== strpos( $one, '<title>Vacancies</title>' ) && $one === str_replace( "<title>ProsperGenics</title>\n", '', $vac ), '/vacancies/: the bare <title>ProsperGenics</title> goes (with its line), the page\'s own stays, nothing else changes' );
ok( $one === prospergenics_2026_listings_one_title( $one ), 'one title: nothing to do' );
$two_real = str_replace( '<title>ProsperGenics</title>', '<title>Jobs</title>', $vac );
ok( $two_real === prospergenics_2026_listings_one_title( $two_real ), 'two titles that both say something: left alone' );
$two_bare = str_replace( '<title>Vacancies</title>', '<title>ProsperGenics</title>', $vac );
ok( $two_bare === prospergenics_2026_listings_one_title( $two_bare ), 'only the site name twice: left alone (no title would be left)' );
$other_site = prospergenics_2026_listings_one_title( str_replace( '<title>ProsperGenics</title>', '<title>Other</title>', $vac ), 'Other' );
ok( 1 === substr_count( $other_site, '<title' ) && false !== strpos( $other_site, '<title>Vacancies</title>' ), 'the site name comes from WordPress (get_bloginfo)' );
$body_title = str_replace( '</body>', '<svg><title>ProsperGenics</title></svg></body>', $one );
ok( $body_title === prospergenics_2026_listings_one_title( $body_title ), 'a <title> in the body (an SVG): not counted, not touched' );

$tool = file_get_contents( "$fixture/tool-detail.html" );
$m0   = metas( $tool );
ok( isset( $m0['og:url'], $m0['og:image'], $m0['twitter:card'] ) && ! isset( $m0['og:title'], $m0['og:description'], $m0['twitter:title'], $m0['twitter:description'] ), 'fixture: a tool page with og:url and og:image from the theme, no title or description tags' );
$t  = prospergenics_2026_listings_share_tags( $tool );
$m1 = metas( $t );
preg_match( '#<meta name="description" content="([^"]*)"#', $tool, $plugin_desc );
$plugin_desc = html_entity_decode( $plugin_desc[1], ENT_QUOTES, 'UTF-8' );
ok( array( 'Jengo Meet — ProsperGenics Tools' ) === $m1['og:title'] && $m1['og:title'] === $m1['twitter:title'], 'tool page: og:title and twitter:title are the page\'s own <title> ("Jengo Meet — ProsperGenics Tools")' );
ok( array( $plugin_desc ) === $m1['og:description'] && $m1['og:description'] === $m1['twitter:description'] && 0 === strpos( $plugin_desc, 'Jengo Meet records and transcribes meetings' ), 'og:description and twitter:description are its own description' );
ok( false !== strpos( $t, '<meta property="og:url" content="' . TEST_HOME . '/tools/jengo-meet/" />' . "\n" . '<meta property="og:title" content="Jengo Meet — ProsperGenics Tools" />' . "\n" . '<meta property="og:description" content="' ), 'right after og:url, one per line' );
ok( $tool === str_replace( array( "<meta property=\"og:title\" content=\"Jengo Meet — ProsperGenics Tools\" />\n", "<meta name=\"twitter:title\" content=\"Jengo Meet — ProsperGenics Tools\" />\n" ), '', preg_replace( '#<meta (?:property="og|name="twitter):description" content="[^"]*" />\n#', '', $t ) ), 'nothing else changes' );
ok( $t === prospergenics_2026_listings_share_tags( $t ), 'tags that are there are never added twice (running it again changes nothing)' );

$members = file_get_contents( "$fixture/members-head.html" );
$m2      = metas( prospergenics_2026_listings_document( $members, array( 'fonts_css' => $fonts ) ) );
ok( array( 'Members — ProsperGenics' ) === $m2['og:title'] && array( 'Engineers, designers, researchers and entrepreneurs. The people who turn skills, ideas and opportunities into real value.' ) === $m2['og:description'] && $m2['og:title'] === $m2['twitter:title'] && $m2['og:description'] === $m2['twitter:description'] && array( TEST_HOME . '/members/' ) === $m2['og:url'], '/members/ (list page, as test sent it): the list\'s own title and description, its own og:url' );
$vd = prospergenics_2026_listings_document( $vac, array( 'fonts_css' => $fonts ) );
$m3 = metas( $vd );
ok( 1 === substr_count( $vd, '<title' ) && array( 'Vacancies' ) === $m3['og:title'] && array( 'Browse 38 vacancies. Filter by city, skill, and more.' ) === $m3['og:description'] && 1 === substr_count( $vd, 'fonts/fonts.css' ), '/vacancies/: one title, and the sharing tags take that one, not "ProsperGenics"' );

$amp = str_replace( '<title>Jengo Meet — ProsperGenics Tools</title>', '<title>R&amp;D &quot;tools&quot; — ProsperGenics</title>', $tool );
$m4  = metas( prospergenics_2026_listings_share_tags( $amp ) );
ok( array( 'R&D "tools" — ProsperGenics' ) === $m4['og:title'] && false !== strpos( prospergenics_2026_listings_share_tags( $amp ), 'content="R&amp;D &quot;tools&quot; — ProsperGenics"' ), 'entities in the title: decoded once, escaped once' );
$has = str_replace( '<meta name="twitter:card"', '<meta property="og:title" content="Set by the plugin" />' . "\n" . '<meta name="twitter:card"', $tool );
$m5  = metas( prospergenics_2026_listings_share_tags( $has ) );
ok( array( 'Set by the plugin' ) === $m5['og:title'] && array( 'Jengo Meet — ProsperGenics Tools' ) === $m5['twitter:title'] && isset( $m5['og:description'] ), 'a tag the page already has (once the plugin prints its own) is kept; only the missing ones come' );
$old = file_get_contents( "$fixture/services.html" ); // before #6522: the homepage's tags and a second description
ok( $old === prospergenics_2026_listings_share_tags( $old ), 'two descriptions and existing og:title/twitter tags (an older shape): nothing added' );
$no_desc = preg_replace( '#<meta name="description"[^>]*>\n#', '', $tool );
$m6      = metas( prospergenics_2026_listings_share_tags( $no_desc ) );
ok( isset( $m6['og:title'], $m6['twitter:title'] ) && ! isset( $m6['og:description'] ) && ! isset( $m6['twitter:description'] ), 'no description: title tags only' );
$no_url = str_replace( '<meta property="og:url" content="' . TEST_HOME . '/tools/jengo-meet/" />' . "\n", '', $tool );
$t7     = prospergenics_2026_listings_share_tags( $no_url );
ok( isset( metas( $t7 )['og:title'] ) && strpos( $t7, 'og:title' ) < stripos( $t7, '</head>' ) && strpos( $t7, 'og:title' ) > strpos( $t7, '<title>' ), 'no og:url: the tags go at the end of the <head>' );
ok( 'x<p>no head</p>' === prospergenics_2026_listings_share_tags( 'x<p>no head</p>' ), 'no <head>: untouched' );
$xss = str_replace( '<title>Jengo Meet — ProsperGenics Tools</title>', '<title>&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;</title>', $tool );
ok( false === strpos( prospergenics_2026_listings_share_tags( $xss ), '"><script>' ), 'a title with markup in it stays text in the attribute' );

// In the whole-page buffer, together with the fonts.
$GLOBALS['__hooks']['prospergenics_2026_listings_takeover'] = array( function () { return true; } );
function get_bloginfo( $k ) { return 'ProsperGenics'; }
list( $opened, $o ) = through_buffer( $buffer, $flag, $vac );
ok( 1 === substr_count( $o, '<title' ) && isset( metas( $o )['og:title'] ), 'the whole-page buffer applies them on a listings page' );
// listing-list.php / listing-detail.php call get_header(), so did_action('get_header') is 1 when
// wp_head fires. The buffer must still fix the page.
$GLOBALS['__did']['get_header'] = 1;
list( $opened, $o ) = through_buffer( $buffer, $flag, $vac );
ok( 1 === substr_count( $o, '<title' ) && isset( metas( $o )['og:title'] ), '/vacancies/ (get_header called in template): one title, sharing tags — the buffer fixes it' );
$GLOBALS['__did']['get_header'] = 0;

echo "/about/ has its og:url (#7233)\n";
$about_src = file_get_contents( $design . '/about/index.html' );
$about_php = file_get_contents( $theme . '/page-about.php' );
ok( 1 === substr_count( $about_src, '<meta property="og:url" content="https://test.prospergenics.com/about/" />' ), 'about/index.html: og:url is the About page' );
ok( 1 === substr_count( $about_php, '<meta property="og:url" content="<?php echo esc_url( home_url( \'/about/\' ) ); ?>" />' ) && false === strpos( $about_php, 'content="https://test.prospergenics.com/about/"' ), 'page-about.php: og:url from home_url(), so it is right on any site' );
preg_match_all( '#<meta property="(og:[a-z_]+)"#', $about_php, $og );
ok( array( 'og:description', 'og:image', 'og:title', 'og:type', 'og:url' ) === array_values( array_unique( ( function ( $a ) { sort( $a ); return $a; } )( $og[1] ) ) ) && count( $og[1] ) === count( array_unique( $og[1] ) ), 'About: og:type, og:url, og:title, og:description and og:image, each once' );

echo "Instructor names link to their /people/ page (#6524)\n";
$people_json = json_decode( file_get_contents( $theme . '/inc/people.json' ), true );
$people      = $people_json['people'];
function prospergenics_2026_people() { return $GLOBALS['people']; } // inc/platform-profiles.php reads the same file
$home = TEST_HOME . '/';
$martien = '<a href="' . TEST_HOME . '/people/martien/">Martien de Jong</a>';
ok( 'martien' === prospergenics_2026_person_slug_for_name( 'Martien de Jong', $people ), 'a full name from people.json: its slug' );
ok( 'martien' === prospergenics_2026_person_slug_for_name( "  martien  DE\tjong ", $people ) && 'martien' === prospergenics_2026_person_slug_for_name( 'MARTIEN DE JONG', $people ), 'any case and spacing' );
ok( 'lessy' === prospergenics_2026_person_slug_for_name( 'Lessy', $people ) && 'lessy' === prospergenics_2026_person_slug_for_name( 'Finehas Lesiamon', $people ) && 'simitia' === prospergenics_2026_person_slug_for_name( 'sandra', $people ), 'the short name people.json lists (aka: Lessy, Sandra) and the full name both' );
$parts = array( 'Martien', 'de Jong', 'Martien de Jong (founder)', 'Dr. Martien de Jong', 'Lessy Mpoe', 'Mpoe', 'ProsperGenics', 'Jane Doe', '', '   ' );
ok( array() === array_filter( array_map( function ( $n ) use ( $people ) { return prospergenics_2026_person_slug_for_name( $n, $people ); }, $parts ) ), 'part of a name, a name with more around it, the provider, an unknown or empty name: no slug' );
$twice = array( 'a' => array( 'name' => 'Ann One', 'aka' => 'Annie' ), 'b' => array( 'name' => 'Ann Two', 'aka' => 'Annie' ), 'c' => array( 'name' => 'Bad Slug' ) );
ok( '' === prospergenics_2026_person_slug_for_name( 'Annie', $twice ) && 'a' === prospergenics_2026_person_slug_for_name( 'Ann One', $twice ), 'a name two people share links to neither' );
ok( '' === prospergenics_2026_person_slug_for_name( 'Bad Slug', array( 'x/../y' => array( 'name' => 'Bad Slug' ) ) ), 'a slug that is not a plain slug is never put in a URL' );
ok( $martien === prospergenics_2026_person_name_html( 'Martien de Jong', $people, $home ) && $martien === prospergenics_2026_person_name_html( 'Martien de Jong', $people, TEST_HOME ), 'a known name: a link to /people/<slug>/ with the name as its text' );
ok( 'ProsperGenics' === prospergenics_2026_person_name_html( 'ProsperGenics', $people, $home ) && 'Jane Doe' === prospergenics_2026_person_name_html( ' Jane Doe ', $people, $home ), 'an unknown name: plain text, no link' );
$evil = prospergenics_2026_person_name_html( '<img src=x onerror=alert(1)>Martien de Jong', $people, $home );
ok( false === strpos( $evil, '<img' ) && false === strpos( $evil, '<a ' ) && false !== strpos( $evil, '&lt;img' ), 'HTML in a name: escaped, shown as text, no link' );
ok( false === strpos( prospergenics_2026_person_name_html( 'Tom & "Jerry"', $people, $home ), '"Jerry"' ), 'quotes and ampersands are escaped' );

$aisl = file_get_contents( $fixture . '/course-detail-instructor.html' );
ok( 1 === substr_count( $aisl, '<span class="ch-badge">👤 Martien de Jong</span>' ) && 1 === substr_count( $aisl, '<span class="lbl">Instructor</span><span class="val">Martien de Jong</span>' ), 'fixture: the AI Software Lifecycle course page names Martien de Jong as plain text twice' );
$o = prospergenics_2026_listings_instructor_links( $aisl, $people, $home );
ok( 1 === substr_count( $o, '<span class="ch-badge">👤 ' . $martien . '</span>' ), 'the 👤 badge in the hero: the name links to /people/martien/ (the emoji stays outside the link)' );
ok( 1 === substr_count( $o, '<span class="lbl">Instructor</span><span class="val">' . $martien . '</span>' ), '"Course details": the instructor links to /people/martien/' );
ok( 2 === substr_count( $o, '<a href="' . TEST_HOME . '/people/' ) && str_replace( array( '<a href="' . TEST_HOME . '/people/martien/">', '</a>' ), '', $o ) === str_replace( '</a>', '', $aisl ), 'nothing else on the page changes' );
ok( prospergenics_2026_listings_instructor_links( $o, $people, $home ) === $o, 'running it twice changes nothing' );
$learn = file_get_contents( $fixture . '/course-learn.html' );
$lo    = prospergenics_2026_listings_instructor_links( $learn, $people, $home );
ok( 1 === substr_count( $lo, '<span class="lh-badge">👤 ' . $martien . '</span>' ) && 1 === substr_count( $lo, '/people/' ) - substr_count( $learn, '/people/' ), 'the course\'s lessons page: its 👤 badge links too, nothing else' );
$html_course = file_get_contents( $fixture . '/course-detail.html' );
ok( $html_course === prospergenics_2026_listings_instructor_links( $html_course, $people, $home ), 'a course without an instructor (HTML): untouched' );
$unknown = str_replace( 'Martien de Jong', 'Jane Doe', $aisl );
ok( $unknown === prospergenics_2026_listings_instructor_links( $unknown, $people, $home ), 'an instructor people.json does not know: plain text, untouched' );
$lessy = str_replace( '<span class="val">Martien de Jong</span>', '<span class="val"> Lessy </span>', $aisl );
ok( false !== strpos( prospergenics_2026_listings_instructor_links( $lessy, $people, $home ), '<span class="val"> <a href="' . TEST_HOME . '/people/lessy/">Lessy</a> </span>' ), 'a short name (Lessy) links too, the spacing around it stays' );
$marked = str_replace( '<span class="val">Martien de Jong</span>', '<span class="val"><b>Martien de Jong</b></span>', $aisl );
ok( false !== strpos( prospergenics_2026_listings_instructor_links( $marked, $people, $home ), '<span class="val"><b>Martien de Jong</b></span>' ), 'a value with markup in it: left as the plugin made it' );
$ent = str_replace( '<span class="val">Martien de Jong</span>', '<span class="val">Martien de&#32;Jong</span>', $aisl );
ok( false !== strpos( prospergenics_2026_listings_instructor_links( $ent, $people, $home ), '<span class="val">' . $martien . '</span>' ), 'an entity in the plugin\'s text is read as the character it stands for' );
$changed = array();
foreach ( array( 'tool-detail', 'service-detail', 'member-detail', 'members', 'services' ) as $f ) {
	$h = file_get_contents( "$fixture/$f.html" );
	if ( prospergenics_2026_listings_instructor_links( $h, $people, $home ) !== $h ) {
		$changed[] = $f;
	}
}
ok( ! $changed, 'tool, service and member pages: untouched' . ( $changed ? ': ' . implode( ', ', $changed ) : '' ) );
$taken = prospergenics_2026_listings_takeover( $aisl, '/courses/ai-software-lifecycle/', $chrome );
ok( 2 === substr_count( $taken, $martien ) && false !== strpos( $taken, 'HEADER' ), 'in the takeover (page filter) on /courses/ai-software-lifecycle/: both links' );
ok( 0 === substr_count( prospergenics_2026_listings_takeover( $aisl, '/tools/jengo-meet/', $chrome ), '/people/martien/' ), 'on a page outside /courses/: not applied' );

// The listings course cards on /courses/ (inc/courses/listings.php, card #7760).
function prospergenics_courses_lesson_count_label( $n ) { return $n . ' lessons'; }
require $theme . '/inc/courses/listings.php';
$card_item = array( 'slug' => 'ai-software-lifecycle', 'title' => 'AI Software Lifecycle', 'summary' => '', 'skills' => array(), 'provider' => 'ProsperGenics', 'instructor' => 'Martien de Jong', 'lessons' => 0, 'duration' => '' );
ok( false !== strpos( prospergenics_courses_listing_card( $card_item ), '<p class="pgc-card-by">By ' . $martien . '</p>' ), 'a listings course card: "By Martien de Jong" links to /people/martien/' );
ok( false !== strpos( prospergenics_courses_listing_card( array( 'instructor' => '' ) + $card_item ), '<p class="pgc-card-by">By ProsperGenics</p>' ), 'no instructor: "By ProsperGenics", no link' );
ok( false !== strpos( prospergenics_courses_listing_card( array( 'instructor' => 'Jane Doe' ) + $card_item ), '<p class="pgc-card-by">By Jane Doe</p>' ), 'an instructor people.json does not know: text' );
$evil_card = prospergenics_courses_listing_card( array( 'instructor' => '"><script>alert(1)</script>' ) + $card_item );
ok( false === strpos( $evil_card, '<script>' ) && false !== strpos( $evil_card, '&lt;script&gt;' ), 'an instructor with markup: escaped' );
$courses_css = file_get_contents( $theme . '/assets/platform/courses.css' );
ok( (bool) preg_match( '#\.pgc-card-by a\{position:relative;z-index:1;#', $courses_css ), 'courses.css: the byline link sits above the card\'s stretched title link, so it can be clicked' );
$chrome_css = file_get_contents( $theme . '/inc/site-chrome/site-chrome.css' );
ok( false !== strpos( $chrome_css, '.ch-badge a, .lh-badge a { color: inherit; text-decoration: underline;' ) && false !== strpos( $chrome_css, '.sc-row .val a { color: #1a7a46; text-decoration: underline;' ), 'site-chrome.css: the links are underlined, white in the badge, green in "Course details"' );

echo $failures ? "\n$failures FAILED\n" : "\nAll assertions passed.\n";
exit( $failures ? 1 : 0 );

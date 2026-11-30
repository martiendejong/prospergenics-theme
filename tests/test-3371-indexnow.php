<?php
/**
 * IndexNow (task 3371): URLs are only submitted from the production host, for public post types,
 * and never while importing. Run with: php tests/test-3371-indexnow.php
 */
$theme = dirname( __DIR__ ) . '/wp-theme/prospergenics-2026';
$failures = 0;
function ok( $c, $m ) { global $failures; if ( $c ) { echo "  PASS  $m\n"; } else { echo "  FAIL  $m\n"; $failures++; } }

define( 'ABSPATH', '/' );
$GLOBALS['home'] = 'https://prospergenics.com/';
$GLOBALS['hooks'] = array();
$GLOBALS['posts'] = array();
function home_url( $p = '' ) { return rtrim( $GLOBALS['home'], '/' ) . $p; }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function add_action( $h, $cb, $p = 10, $n = 1 ) { $GLOBALS['hooks'][ $h ][] = $cb; }
function wp_json_encode( $v ) { return json_encode( $v ); }
function get_post_type_object( $t ) { return isset( $GLOBALS['types'][ $t ] ) ? (object) array( 'public' => $GLOBALS['types'][ $t ] ) : null; }
function get_permalink( $p ) { return 'https://prospergenics.com/' . $p->post_name . '/'; }
function wp_remote_post( $u, $a ) { $GLOBALS['posts'][] = json_decode( $a['body'], true ); return array( 'code' => 200 ); }
function wp_remote_retrieve_response_code( $r ) { return 200; }
function is_wp_error( $r ) { return false; }
$GLOBALS['types'] = array( 'page' => true, 'post' => true, 'pg_lesson' => true, 'attachment' => true, 'revision' => false, 'nav_menu_item' => false );

require $theme . '/inc/indexnow.php';
function fire( $new, $type, $name = 'x' ) {
	$GLOBALS['posts'] = array();
	$post = (object) array( 'post_type' => $type, 'post_name' => $name );
	foreach ( $GLOBALS['hooks']['transition_post_status'] as $cb ) { $cb( $new, 'draft', $post ); }
	return count( $GLOBALS['posts'] );
}

echo "IndexNow gating\n";
ok( 1 === fire( 'publish', 'page' ), 'production: a published page is submitted' );
ok( 'prospergenics.com' === $GLOBALS['posts'][0]['host'] && array( 'https://prospergenics.com/x/' ) === $GLOBALS['posts'][0]['urlList'], 'host and url are in the request' );
ok( 0 === fire( 'draft', 'page' ), 'a draft is not submitted' );
ok( 0 === fire( 'publish', 'revision' ), 'a revision is not submitted' );
ok( 0 === fire( 'publish', 'nav_menu_item' ), 'a menu item is not submitted' );
ok( 0 === fire( 'publish', 'attachment' ), 'an attachment is not submitted' );
ok( 0 === fire( 'publish', 'unknown_type' ), 'an unregistered post type is not submitted' );
$GLOBALS['home'] = 'https://test.prospergenics.com/';
ok( 0 === fire( 'publish', 'page' ), 'test.prospergenics.com never submits' );
ok( false === pg_indexnow_submit_all(), 'the bulk submit is also production only' );
$GLOBALS['home'] = 'http://localhost:8080/';
ok( 0 === fire( 'publish', 'post' ), 'a local copy never submits' );
$GLOBALS['home'] = 'https://prospergenics.com/';
define( 'WP_IMPORTING', true );
ok( 0 === fire( 'publish', 'pg_lesson' ), 'an import (WP_IMPORTING) never submits' );

echo $failures ? "$failures FAILED\n" : "All passed\n";
exit( $failures ? 1 : 0 );

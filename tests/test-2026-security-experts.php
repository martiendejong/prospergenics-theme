<?php
/**
 * Standalone test for the security experts module (inc/security-experts/):
 * profile validation, personal MCP tokens, and the MCP JSON-RPC server end to end against an
 * in-memory user-meta store.
 *
 * Run with: php tests/test-2026-security-experts.php
 */

$theme = dirname( __DIR__ ) . "/design/new-hero-2026-10/wp/inc/security-experts/";
$failures = 0;
function ok( $c, $m ) { global $failures; if ( $c ) { echo "  PASS  $m\n"; } else { echo "  FAIL  $m\n"; $failures++; } }

// ───────────── WP stubs (in memory) ─────────────
define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 );
class WP_Error { public $c; public $m; public $d; function __construct( $c = '', $m = '', $d = null ) { $this->c = $c; $this->m = $m; $this->d = $d; } function get_error_code() { return $this->c; } function get_error_message() { return $this->m; } function get_error_data() { return $this->d; } }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function wp_slash( $v ) { return $v; }
function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); }
function home_url( $p = '' ) { return 'https://test.example/' . ltrim( $p, '/' ); }
function rest_url( $p = '' ) { return 'https://test.example/wp-json/' . ltrim( $p, '/' ); }
function do_action( ...$a ) {}
function add_action( ...$a ) {}
function sanitize_title( $s ) { return strtolower( preg_replace( '/[^a-z0-9]+/i', '-', $s ) ); }
function get_userdata( $id ) { return isset( $GLOBALS['users'][ $id ] ) ? (object) $GLOBALS['users'][ $id ] : false; }
function prospergenics_expert_user_slug( $u ) { return sanitize_title( $u->user_login ); }
function prospergenics_client_ip() { return '203.0.113.9'; }
$GLOBALS['users'] = array( 7 => array( 'ID' => 7, 'user_login' => 'mara', 'display_name' => 'Mara' ), 8 => array( 'ID' => 8, 'user_login' => 'other', 'display_name' => 'Other' ) );
$GLOBALS['meta'] = array(); $GLOBALS['transients'] = array();
function get_transient( $k ) { return $GLOBALS['transients'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transients'][ $k ] = $v; return true; }
function get_user_meta( $id, $key, $single = true ) {
	$rows = $GLOBALS['meta'][ $id ][ $key ] ?? array();
	return $single ? ( $rows[0] ?? '' ) : $rows;
}
function update_user_meta( $id, $key, $val, $prev = '' ) {
	if ( '' !== $prev ) { foreach ( $GLOBALS['meta'][ $id ][ $key ] as $i => $r ) { if ( $r === $prev ) { $GLOBALS['meta'][ $id ][ $key ][ $i ] = $val; return true; } } return false; }
	$GLOBALS['meta'][ $id ][ $key ] = array( $val ); return true;
}
function add_user_meta( $id, $key, $val ) { $GLOBALS['meta'][ $id ][ $key ][] = $val; return true; }
function delete_user_meta( $id, $key, $val = '' ) {
	foreach ( $GLOBALS['meta'][ $id ][ $key ] ?? array() as $i => $r ) { if ( '' === $val || $r === $val ) { unset( $GLOBALS['meta'][ $id ][ $key ][ $i ] ); $GLOBALS['meta'][ $id ][ $key ] = array_values( $GLOBALS['meta'][ $id ][ $key ] ); return true; } }
	return false;
}
function get_users( $a ) {
	$out = array();
	foreach ( $GLOBALS['meta'] as $id => $m ) { foreach ( $m[ $a['meta_key'] ] ?? array() as $r ) { if ( false !== strpos( $r, $a['meta_value'] ) ) { $out[] = $id; break; } } }
	return $out;
}
// requests.php is not unit-tested here (it needs the post tables); the api layer only calls these:
function pgse_request_new_count( $u ) { return 0; }
function pgse_request_list( $u, $s = '', $l = 50 ) { return array(); }
function pgse_request_get( $id, $u = 0 ) { return null; }
function pgse_request_respond( $id, $u, $s, $m = '' ) { return new WP_Error( 'pgse_not_found', 'Request not found.', array( 'status' => 404 ) ); }
class WP_REST_Request { function get_header( $h ) { return ''; } }

foreach ( array( 'schema', 'data', 'tokens', 'api', 'mcp' ) as $f ) { require $theme . $f . '.php'; }

// ───────────── schema ─────────────
echo "schema\n";
list( $c, $e ) = pgse_sanitize_profile( array( 'headline' => "  <b>Pentester</b>\n  ", 'story' => str_repeat( 'x', 2000 ), 'bogus' => 'x' ) );
ok( $c['headline'] === 'Pentester', 'tags stripped, whitespace collapsed' );
list( $c2 ) = pgse_sanitize_profile( array( 'stats' => array( array( 'value' => '<48h', 'label' => 'first response' ), array( 'value' => '<script>alert(1)</script>12', 'label' => '<b>x</b>' ) ) ) );
ok( $c2['stats'][0]['value'] === '<48h', 'a value like "<48h" survives (it is text, not a tag)' );
ok( $c2['stats'][1]['value'] === 'alert(1)12' && $c2['stats'][1]['label'] === 'x', 'real tags are stripped' );
ok( mb_strlen( $c['story'] ) === 1500, 'story capped at 1500' );
ok( ! isset( $c['bogus'] ) && ! array_key_exists( 'location', $c ), 'unknown and absent keys are not touched' );
list( $c, $e ) = pgse_sanitize_profile( array( 'radar' => array( array( 'name' => 'Web', 'value' => 150 ), array( 'name' => 'Cloud', 'value' => -5 ), array( 'name' => 'AI', 'value' => '77' ) ) ) );
ok( $c['radar'][0]['value'] === 100 && $c['radar'][1]['value'] === 0 && $c['radar'][2]['value'] === 77, 'radar values clamped to 0-100' );
list( , $e ) = pgse_sanitize_profile( array( 'radar' => array( array( 'name' => 'Web', 'value' => 50 ) ) ) );
ok( isset( $e['radar'] ), 'a radar with fewer than 3 areas is refused' );
list( $c, $e ) = pgse_sanitize_profile( array( 'pgp' => '9f2a 41c7 0b3d e6a8 5c19' ) );
ok( $c['pgp'] === '9F2A 41C7 0B3D E6A8 5C19' && ! $e, 'pgp fingerprint normalised' );
list( , $e ) = pgse_sanitize_profile( array( 'pgp' => 'not hex at all, really' ) );
ok( isset( $e['pgp'] ), 'bad pgp fingerprint refused' );
list( $c ) = pgse_sanitize_profile( array( 'disclosures' => array( array( 'year' => '2026', 'title' => 'SSRF', 'severity' => 'Nope' ), array( 'year' => 'x', 'title' => '' ) ) ) );
ok( count( $c['disclosures'] ) === 1 && $c['disclosures'][0]['severity'] === 'Medium', 'disclosure: empty title dropped, bad severity -> Medium' );
list( $c ) = pgse_sanitize_profile( array( 'focus' => array_fill( 0, 20, array( 'title' => 'T', 'text' => 'x' ) ), 'languages' => 'English, Nederlands,,' ) );
ok( count( $c['focus'] ) === 6 && $c['languages'] === array( 'English', 'Nederlands' ), 'list sizes capped, language string split' );
list( $c, $e ) = pgse_sanitize_request( array( 'name' => 'A', 'email' => 'bad', 'message' => 'short' ) );
ok( isset( $e['email'], $e['message'], $e['consent'] ), 'request: bad email, short message and missing consent refused' );
ok( in_array( 'a headline', pgse_missing_for_review( pgse_empty_profile() ), true ), 'empty profile lists what is missing for review' );

// ───────────── tokens ─────────────
echo "tokens\n";
list( $id, $tok ) = pgse_token_create( 7, 'Claude Code' );
ok( preg_match( '/^pgse_[0-9a-f]{48}$/', $tok ) === 1, 'token has the expected shape' );
ok( strpos( json_encode( $GLOBALS['meta'] ), $tok ) === false, 'the plain token is not stored (hash only)' );
ok( pgse_token_user( $tok ) === 7, 'token resolves to its owner' );
ok( pgse_token_user( 'pgse_' . str_repeat( '0', 48 ) ) === 0, 'unknown token resolves to nobody' );
ok( pgse_token_list( 7 )[0]['name'] === 'Claude Code' && ! isset( pgse_token_list( 7 )[0]['hash'] ), 'list shows the name, never the hash' );
ok( ! pgse_token_revoke( 8, $id ), 'another user cannot revoke it' );
ok( pgse_token_revoke( 7, $id ) && pgse_token_user( $tok ) === 0, 'revoked token stops working' );
$GLOBALS['transients'] = array();
for ( $i = 0; $i < 25; $i++ ) { pgse_token_user( 'pgse_' . str_repeat( 'a', 47 ) . dechex( $i % 16 ) ); }
list( , $good ) = pgse_token_create( 7 );
ok( pgse_token_user( $good ) === 0, 'after 20 failures the IP is blocked, even for a valid token' );
$GLOBALS['transients'] = array();

// ───────────── MCP ─────────────
echo "mcp\n";
$call = function ( $method, $params = array(), $id = 1 ) { return pgse_mcp_handle( 7, array( 'jsonrpc' => '2.0', 'id' => $id, 'method' => $method, 'params' => $params ) ); };
$text = function ( $r ) { return json_decode( $r['result']['content'][0]['text'], true ); };
$r = $call( 'initialize', array( 'protocolVersion' => '2025-06-18' ) );
ok( $r['result']['protocolVersion'] === '2025-06-18' && isset( $r['result']['capabilities']['tools'] ), 'initialize echoes the client protocol version and offers tools' );
ok( pgse_mcp_handle( 7, array( 'jsonrpc' => '2.0', 'method' => 'notifications/initialized' ) ) === null, 'a notification gets no response' );
$names = array_column( $call( 'tools/list' )['result']['tools'], 'name' );
ok( $names === array( 'get_profile', 'get_profile_schema', 'update_profile', 'submit_for_review', 'take_offline', 'list_requests', 'get_request', 'respond_to_request' ), 'tools/list names the 8 tools' );
$t = $text( $call( 'tools/call', array( 'name' => 'get_profile' ) ) );
ok( $t['status'] === 'draft' && $t['profile']['accepting'] === true, 'get_profile on a new expert: draft' );
$r = $call( 'tools/call', array( 'name' => 'update_profile', 'arguments' => array( 'changes' => array( 'headline' => 'Offensive Security Consultant', 'story' => 'A story.', 'quote' => 'Break first.', 'focus' => array( array( 'title' => 'Pentest', 'text' => 'Web' ) ), 'engagements' => array( array( 'title' => 'Rapid', 'when' => '3 days', 'text' => 'x' ) ) ) ) ) );
ok( ! isset( $r['result']['isError'] ) && $text( $r )['profile']['headline'] === 'Offensive Security Consultant', 'update_profile saves a partial change' );
ok( get_user_meta( 7, '_pg_expert_title' ) === 'Offensive Security Consultant' && json_decode( get_user_meta( 7, '_pg_expert_categories' ) ) === array( 'security' ), 'saving joins the security category and sets the directory title' );
$r = $call( 'tools/call', array( 'name' => 'update_profile', 'arguments' => array( 'changes' => array( 'pgp' => 'zzz' ) ) ) );
ok( $r['result']['isError'] === true && isset( $text( $r )['errors']['pgp'] ), 'invalid change comes back as a tool error with the field errors' );
ok( $text( $call( 'tools/call', array( 'name' => 'get_profile' ) ) )['profile']['headline'] === 'Offensive Security Consultant', 'a refused change leaves the profile alone' );
$r = $call( 'tools/call', array( 'name' => 'submit_for_review' ) );
ok( empty( $r['result']['isError'] ) && $text( $r )['status'] === 'pending', 'a complete profile can be submitted: pending' );
ok( $text( $call( 'tools/call', array( 'name' => 'take_offline' ) ) )['status'] === 'draft', 'take_offline returns it to draft' );
$r = $call( 'tools/call', array( 'name' => 'get_request', 'arguments' => array( 'id' => 99 ) ) );
ok( $r['result']['isError'] === true, 'an unknown request is a tool error' );
ok( $call( 'nope' )['error']['code'] === -32601, 'unknown method: JSON-RPC -32601' );
ok( pgse_mcp_handle( 7, array( 'foo' => 1 ) )['error']['code'] === -32600, 'malformed message: -32600' );
$other = pgse_mcp_handle( 8, array( 'jsonrpc' => '2.0', 'id' => 5, 'method' => 'tools/call', 'params' => array( 'name' => 'get_profile' ) ) );
ok( json_decode( $other['result']['content'][0]['text'], true )['profile']['headline'] === '', 'another expert sees their own (empty) profile, never this one' );
ok( strpos( json_encode( pgse_mcp_tools() ), 'untrusted' ) !== false && strpos( json_encode( pgse_mcp_tools() ), 'EMAILED' ) !== false, 'tool descriptions warn about untrusted text and outbound email' );

echo $failures ? "\n$failures FAILED\n" : "\nall passed\n";
exit( $failures ? 1 : 0 );

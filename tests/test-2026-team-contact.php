<?php
/**
 * (stub block shared with test-2026-security-researchers.php; the tests of THIS file start at "team contact")
 * Standalone test for the security RESEARCHER layer (inc/security-experts/researchers.php,
 * researcher-contact.php, researcher-pages.php and the researcher branches of data/render/api):
 * consent-export import rules, DRAFT-only profiles, credit rendering (no shield, no "accepting",
 * no engagement heading when contact is off), the contact relay (headers, sink, rate limits, truthful text),
 * staff-reviewed edits, the invitation token and the listing-only login block. WordPress is stubbed in memory.
 *
 * Run with: php tests/test-2026-team-contact.php
 */

$theme    = dirname( __DIR__ ) . '/design/new-hero-2026-10/wp/inc/security-experts/';
$failures = 0;
function ok( $c, $m ) { global $failures; if ( $c ) { echo "  PASS  $m\n"; } else { echo "  FAIL  $m\n"; $failures++; } }

// ───────────── WP stubs (in memory) ─────────────
define( 'ABSPATH', __DIR__ . '/' );
define( 'HOUR_IN_SECONDS', 3600 ); define( 'MINUTE_IN_SECONDS', 60 ); define( 'DAY_IN_SECONDS', 86400 );
class WP_Error { public $c; public $m; public $d; function __construct( $c = '', $m = '', $d = null ) { $this->c = $c; $this->m = $m; $this->d = $d; } function get_error_code() { return $this->c; } function get_error_message() { return $this->m; } function get_error_data() { return $this->d; } }
class WP_User { public $ID; public $user_login; public $display_name; public $user_email; function __construct( $a ) { foreach ( $a as $k => $v ) { $this->$k = $v; } } }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function is_email( $e ) { return (bool) filter_var( $e, FILTER_VALIDATE_EMAIL ); }
function wp_slash( $v ) { return $v; }
function wp_json_encode( $d, $f = 0 ) { return json_encode( $d, $f ); }
$GLOBALS['home'] = 'https://www.example.org/';
function home_url( $p = '' ) { return $GLOBALS['home'] . ltrim( $p, '/' ); }
function admin_url( $p = '' ) { return $GLOBALS['home'] . 'wp-admin/' . ltrim( $p, '/' ); }
function wp_parse_url( $u, $c = -1 ) { return parse_url( $u, $c ); }
function rest_url( $p = '' ) { return $GLOBALS['home'] . 'wp-json/' . ltrim( $p, '/' ); }
$GLOBALS['filters'] = array();
function add_action( $h, $cb, $p = 10, $n = 1 ) { $GLOBALS['filters'][ $h ][] = $cb; }
function add_filter( $h, $cb, $p = 10, $n = 1 ) { $GLOBALS['filters'][ $h ][] = $cb; }
function apply_filters( $h, $v, ...$a ) { foreach ( $GLOBALS['filters'][ $h ] ?? array() as $cb ) { $v = $cb( $v, ...$a ); } return $v; }
function remove_action( ...$a ) {}
function remove_filter( ...$a ) {}
function do_action( ...$a ) {}
function add_rewrite_rule( ...$a ) {}
function get_option( $k, $d = false ) { return $GLOBALS['options'][ $k ] ?? $d; }
function update_option( $k, $v, $a = null ) { $GLOBALS['options'][ $k ] = $v; return true; }
function wp_next_scheduled( $h ) { return false; }
function wp_schedule_event( ...$a ) {}
function sanitize_title( $s ) { return strtolower( trim( preg_replace( '/[^a-z0-9]+/i', '-', $s ), '-' ) ); }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $s ) { return esc_html( $s ); }
function esc_url( $s ) { return esc_html( $s ); }
function esc_textarea( $s ) { return esc_html( $s ); }
function wp_nonce_field( $a, $n, $r = true, $e = true ) { return '<input type="hidden" name="' . $n . '" value="nonce" />'; }
$_SERVER['REMOTE_ADDR'] = '203.0.113.9';
function wp_hash( $s ) { return hash_hmac( 'sha256', (string) $s, 'test-salt' ); }
function wp_unslash( $v ) { return $v; }
function get_users( $a ) {
	$out = array();
	foreach ( $GLOBALS['users'] as $id => $u ) { if ( ( $GLOBALS['meta'][ $id ][ $a['meta_key'] ][0] ?? null ) === $a['meta_value'] ) { $out[] = $id; } }
	return array_slice( $out, 0, (int) ( $a['number'] ?? 99 ) );
}
function wp_insert_user( $d ) { $id = 100 + count( $GLOBALS['users'] ); $GLOBALS['users'][ $id ] = array( 'ID' => $id, 'user_login' => $d['user_login'], 'display_name' => $d['display_name'], 'user_email' => $d['user_email'] ); return $id; }
function wp_generate_password_real() { return 'x'; }
function get_template_directory_uri() { return 'https://x/theme'; }
$GLOBALS['meta'] = array(); $GLOBALS['transients'] = array(); $GLOBALS['options'] = array();
$GLOBALS['users'] = array();
function get_userdata( $id ) { return isset( $GLOBALS['users'][ $id ] ) ? new WP_User( $GLOBALS['users'][ $id ] ) : false; }
function get_transient( $k ) { return $GLOBALS['transients'][ $k ] ?? false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transients'][ $k ] = $v; return true; }
function get_user_meta( $id, $key, $single = true ) { $rows = $GLOBALS['meta'][ $id ][ $key ] ?? array(); return $single ? ( $rows[0] ?? '' ) : $rows; }
function update_user_meta( $id, $key, $val, $prev = '' ) { $GLOBALS['meta'][ $id ][ $key ] = array( $val ); return true; }
function add_user_meta( $id, $key, $val ) { $GLOBALS['meta'][ $id ][ $key ][] = $val; return true; }
function delete_user_meta( $id, $key, $val = '' ) { unset( $GLOBALS['meta'][ $id ][ $key ] ); return true; }
function prospergenics_expert_user_slug( $u ) { $s = get_user_meta( $u->ID, '_pg_expert_slug', true ); return sanitize_title( $s ? $s : $u->user_login ); }
/** Approved users only, like the real one ( _pg_is_expert = '1' ). */
function prospergenics_expert_users_all() {
	$out = array();
	foreach ( $GLOBALS['users'] as $id => $u ) { if ( '1' === get_user_meta( $id, '_pg_is_expert', true ) ) { $out[ prospergenics_expert_user_slug( new WP_User( $u ) ) ] = new WP_User( $u ); } }
	return $out;
}
// Mail: record, do not send.
$GLOBALS['mails'] = array(); $GLOBALS['mail_fail_first_from'] = false;
function prospergenics_profiles_send_mail( $to, $subject, $body, $type, $user_id = 0, array $headers = array() ) {
	$GLOBALS['mails'][] = compact( 'to', 'subject', 'body', 'type', 'headers' );
	if ( ! empty( $GLOBALS['mail_fail'] ) && 'pgr_relay_failed' !== $type ) { return new WP_Error( 'pg_profiles_mail_failed', 'SMTP refused' ); }
	return true;
}
function wp_generate_password() { return 'x'; }
const ARRAY_A = 'ARRAY_A';
/** In-memory stand-in for $wpdb: only the statements the relay log uses. */
class Fake_Wpdb {
	public $prefix = 'wp_'; public $rows = array(); public $insert_id = 0; public $last_error = '';
	function prepare( $sql, ...$args ) { return array( $sql, $args ); }
	function insert( $t, $d ) { $d['id'] = ++$this->insert_id; $this->rows[ $d['id'] ] = $d; return 1; }
	function update( $t, $d, $w ) { $this->rows[ $w['id'] ] = array_merge( $this->rows[ $w['id'] ], $d ); return 1; }
	function get_row( $q, $o = null ) { return $this->rows[ $q[1][0] ] ?? null; }
	function get_results( $q, $o = null ) {
		$rows = array_reverse( array_values( $this->rows ) );
		if ( false !== strpos( $q[0], "status = 'failed'" ) ) { $rows = array_values( array_filter( $rows, function ( $r ) { return 'failed' === $r['status'] && null !== $r['payload']; } ) ); }
		return $rows;
	}
	function query( $q ) {
		if ( 0 === strpos( $q[0], 'UPDATE' ) ) { foreach ( $this->rows as $id => $r ) { if ( null !== $r['payload'] && $r['created_gmt'] < $q[1][0] ) { $this->rows[ $id ]['payload'] = null; } } }
		if ( 0 === strpos( $q[0], 'DELETE' ) ) { foreach ( $this->rows as $id => $r ) { if ( $r['created_gmt'] < $q[1][0] ) { unset( $this->rows[ $id ] ); } } }
		return 1;
	}
}
$GLOBALS['wpdb'] = new Fake_Wpdb(); $GLOBALS['options']['pgr_relay_log_version'] = '2'; $GLOBALS['options']['admin_email'] = 'admin@example.org';
function pgse_request_get( $id, $u = 0 ) { return $GLOBALS['requests'][ $id ] ?? null; }
function pgse_request_new_count( $u ) { return 0; }
function update_post_meta( $id, $k, $v ) { $GLOBALS['postmeta'][ $id ][ $k ] = $v; return true; }
$GLOBALS['requests'] = array(); $GLOBALS['postmeta'] = array();

require dirname( $theme ) . '/experts/render.php'; // the real card markup
foreach ( array( 'schema', 'data', 'api', 'render', 'researchers', 'researcher-contact', 'researcher-pages', 'researcher-health', 'team-contact' ) as $f ) { require $theme . $f . '.php'; }

function mk_user( $id, $login, $name, $email = 'x@researchers.invalid' ) { $GLOBALS['users'][ $id ] = array( 'ID' => $id, 'user_login' => $login, 'display_name' => $name, 'user_email' => $email ); }
function mk_researcher( $id, $slug, $name, $line, $opts = array() ) {
	mk_user( $id, 'pgr-' . $slug, $name );
	update_user_meta( $id, PGSE_META_KIND, 'researcher' );
	update_user_meta( $id, '_pg_expert_slug', $slug );
	update_user_meta( $id, PGR_META_MODE, $opts['mode'] ?? 'listing' );
	update_user_meta( $id, PGR_META_CONTACT, ! empty( $opts['contact'] ) ? '1' : '0' );
	if ( ! empty( $opts['email'] ) ) { update_user_meta( $id, PGR_META_EMAIL, $opts['email'] ); }
	pgse_save_profile( $id, array( 'headline' => $line, 'story' => $opts['story'] ?? ( $name . ' helped us fix security issues. Credit: ' . $name . '.' ) ) );
	if ( ! empty( $opts['live'] ) ) { update_user_meta( $id, '_pg_is_expert', '1' ); }
}


// ───────────── team contact ─────────────
// the real spam protection (honeypot, signed fill time, links, per IP) is part of the path
require dirname( $theme ) . '/spam-protection.php';
$GLOBALS['filters']['pgt_people'] = array();
add_filter( 'pgt_people', function ( $p ) { return array( 'martien' => 'Martien de Jong', 'frank' => 'Frank Kobaai', 'lessy' => 'Finehas Lesiamon', 'simitia' => 'Simitia Mpoe', 'sjoerd' => 'Sjoerd Schepman' ); } );
function mk_team( $id, $slug, $name, $opts = array() ) {
	mk_user( $id, 'pgt-' . $slug, $name, 'pgt-' . $slug . '@researchers.invalid' );
	update_user_meta( $id, PGT_META_SLUG, $slug );
	update_user_meta( $id, PGR_META_CONTACT, ! empty( $opts['contact'] ) ? '1' : '0' );
	if ( ! empty( $opts['email'] ) ) { update_user_meta( $id, PGR_META_EMAIL, $opts['email'] ); }
}
function good_post( $over = array() ) {
	$t = time() - 30;
	return array_merge( array( 'name' => 'Visitor One', 'email' => 'visitor1@example.org', 'company' => 'Acme', 'message' => 'Hello, I would like to talk about a possible project together.', 'consent' => '1', 'pg_form_time' => $t, 'pg_form_token' => wp_hash( (string) $t ) ), $over );
}
function reset_state() { $GLOBALS['mails'] = array(); $GLOBALS['transients'] = array(); $GLOBALS['wpdb']->rows = array(); }
mk_team( 201, 'frank', 'Frank Kobaai', array( 'contact' => true, 'email' => 'frank.private@example.net' ) );
mk_team( 202, 'sjoerd', 'Sjoerd Schepman' ); // exists, flag OFF, no address
mk_team( 203, 'lessy', 'Finehas Lesiamon', array( 'contact' => true ) ); // flag on but no address yet

echo "team contact: who may receive\n";
ok( array( 'slug' => 'frank', 'name' => 'Frank Kobaai' ) === pgt_person( 'frank' ), 'a person with a team page is found' );
ok( null === pgt_person( 'nobody' ) && null === pgt_person( '../frank' ) && null === pgt_person( '' ), 'unknown or malformed slugs are not people' );
ok( 201 === pgt_user_id( 'frank' ) && 0 === pgt_user_id( 'martien' ), 'the recipient is a placeholder user found by slug' );
ok( pgt_contact_active( 201 ), 'flag on + address: the form is active' );
ok( ! pgt_contact_active( 202 ), 'flag off: not active (default off)' );
ok( ! pgt_contact_active( 203 ), 'flag on but no address: not active' );
mk_user( 300, 'someone', 'Someone' );
ok( ! pgt_contact_active( 300 ) && ! pgt_is_team_user( 300 ), 'an ordinary user is not a team recipient' );
ok( ! pgse_is_researcher( 201 ), 'a team recipient is not a researcher (never listed under /security-researchers/)' );

echo "team contact: the state for the page script never holds the address\n";
$st = pgt_form_state( 'frank' );
ok( true === $st['enabled'] && 'Frank Kobaai' === $st['name'] && wp_hash( (string) $st['time'] ) === $st['token'] && 'pg_website_url' === $st['hp'], 'enabled: name, signed time, honeypot name' );
$js = json_encode( $st );
ok( false === strpos( $js, 'frank.private' ) && false === strpos( $js, '@' ), 'the JSON for the page holds no address' );
ok( array( 'enabled' => false ) === pgt_form_state( 'sjoerd' ), 'flag off: only { enabled: false }' );
ok( array( 'enabled' => false ) === pgt_form_state( 'lessy' ) && array( 'enabled' => false ) === pgt_form_state( 'martien' ) && array( 'enabled' => false ) === pgt_form_state( 'nobody' ), 'no address, no user, no person: off' );

echo "team contact: the mail\n";
list( $subj, $body, $hdr ) = pgr_relay_message( 'Frank Kobaai', good_post(), 'team' );
ok( false !== strpos( $body, 'used the contact form on your page at ProsperGenics' ) && false === strpos( $body, 'credit page' ), 'team text says contact form on your page, not credit page' );
list( , $rbody ) = pgr_relay_message( 'Abyan', good_post() );
ok( false !== strpos( $rbody, 'read your credit page' ), 'researcher text unchanged' );
ok( 'Introduction via ProsperGenics: Visitor One' === $subj && false !== strpos( implode( '|', $hdr ), 'Reply-To: Visitor One <visitor1@example.org>' ), 'subject and Reply-To = the visitor' );

echo "team contact: the post\n";
reset_state();
list( $code, $res ) = pgt_process_post( 'frank', good_post() );
ok( 200 === $code && true === $res['ok'] && 'ok' === $res['status'], 'a good message: 200 ok' );
ok( 1 === count( $GLOBALS['mails'] ) && 'frank.private@example.net' === $GLOBALS['mails'][0]['to'], 'exactly one mail, to Frank only (no copy)' );
ok( false !== strpos( implode( '|', $GLOBALS['mails'][0]['headers'] ), 'Reply-To: Visitor One' ), 'Reply-To is the visitor' );
$row = end( $GLOBALS['wpdb']->rows );
ok( 'sent' === $row['status'] && null === $row['payload'] && 201 === (int) $row['researcher_id'], 'logged, message wiped after the mail server accepted it' );
list( $c2, $r2 ) = pgt_process_post( 'frank', good_post() );
ok( 422 === $c2 && isset( $r2['errors'] ) && 1 === count( $GLOBALS['mails'] ), 'the same visitor address again today: refused, no second mail' );
reset_state();
list( $c3 ) = pgt_process_post( 'sjoerd', good_post() );
ok( 404 === $c3 && 0 === count( $GLOBALS['mails'] ), 'flag off: 404, nothing sent' );
list( $c4 ) = pgt_process_post( 'lessy', good_post() );
ok( 404 === $c4 && 0 === count( $GLOBALS['mails'] ), 'flag on without address: 404, nothing sent' );
list( $c5 ) = pgt_process_post( 'nobody', good_post() ); list( $c6 ) = pgt_process_post( 'martien', good_post() );
ok( 404 === $c5 && 404 === $c6 && 0 === count( $GLOBALS['mails'] ), 'unknown person or no recipient yet: 404' );
list( $c7, $r7 ) = pgt_process_post( 'frank', good_post( array( 'message' => 'too short', 'email' => 'v2@example.org' ) ) );
ok( 422 === $c7 && 0 === count( $GLOBALS['mails'] ), 'a too short message: 422' );
list( $c8, $r8 ) = pgt_process_post( 'frank', good_post( array( 'consent' => '', 'email' => 'v3@example.org' ) ) );
ok( 422 === $c8 && false !== strpos( implode( ' ', $r8['errors'] ), 'agree' ) && 0 === count( $GLOBALS['mails'] ), 'no consent: 422' );
list( $c9, $r9 ) = pgt_process_post( 'frank', good_post( array( 'pg_website_url' => 'http://spam.example', 'email' => 'v4@example.org' ) ) );
ok( 200 === $c9 && true === $r9['ok'] && 0 === count( $GLOBALS['mails'] ), 'honeypot filled: looks like success to a bot, NO mail' );
list( $c10 ) = pgt_process_post( 'frank', good_post( array( 'pg_form_time' => time(), 'pg_form_token' => wp_hash( (string) time() ), 'email' => 'v5@example.org' ) ) );
ok( 200 === $c10 && 0 === count( $GLOBALS['mails'] ), 'sent in under 4 seconds: silently dropped' );
list( $c11 ) = pgt_process_post( 'frank', good_post( array( 'pg_form_token' => 'forged', 'email' => 'v6@example.org' ) ) );
ok( 200 === $c11 && 0 === count( $GLOBALS['mails'] ), 'forged form token: silently dropped' );
$GLOBALS['transients'] = array();
list( $c12 ) = pgt_process_post( 'frank', good_post( array( 'message' => 'See http://a.example http://b.example http://c.example http://d.example for the offer now please.', 'email' => 'v7@example.org' ) ) );
ok( 200 === $c12 && 0 === count( $GLOBALS['mails'] ), 'link stuffing: silently dropped' );
$GLOBALS['transients'] = array();
add_filter( 'pgr_contact_guard', function ( $v, $clean, $post, $e ) { return 'team' === ( $e['kind'] ?? '' ) ? array( 'needs_confirmation' => true, 'notice' => 'Looks like spam.' ) : $v; } );
list( $c13, $r13 ) = pgt_process_post( 'frank', good_post( array( 'email' => 'v8@example.org' ) ) );
ok( 409 === $c13 && 'Looks like spam.' === $r13['flagged'] && 0 === count( $GLOBALS['mails'] ), 'the shared guard can ask a human to confirm (409), nothing sent' );
list( $c14 ) = pgt_process_post( 'frank', good_post( array( 'email' => 'v8@example.org', 'pgr_confirm_send' => '1' ) ) );
ok( 200 === $c14 && 1 === count( $GLOBALS['mails'] ), 'after "this is not spam" the message goes out' );
$GLOBALS['filters']['pgr_contact_guard'] = array();
reset_state();
for ( $i = 0; $i < PGR_RATE_PER_RESEARCHER_DAY; $i++ ) { pgr_rate_check( 201, 'x' . $i . '@example.org', true ); }
list( $c15, $r15 ) = pgt_process_post( 'frank', good_post( array( 'email' => 'fresh@example.org' ) ) );
ok( 422 === $c15 && 0 === count( $GLOBALS['mails'] ), 'more than 10 messages a day for one person: refused' );
reset_state();
$GLOBALS['mail_fail'] = true; list( $c16, $r16 ) = pgt_process_post( 'frank', good_post( array( 'email' => 'v9@example.org' ) ) ); $GLOBALS['mail_fail'] = false;
$frow = end( $GLOBALS['wpdb']->rows );
ok( 200 === $c16 && 'failed' === $r16['status'] && 'failed' === $frow['status'] && null !== $frow['payload'], 'a failing mail server is told honestly and the message is kept for staff' );

echo "team contact: staff switch\n";
$GLOBALS['mails'] = array();
list( $ok1, , $uid1 ) = pgt_set_contact( 'martien', 'info@martiendejong.nl', true );
ok( $ok1 && $uid1 > 0 && pgt_contact_active( $uid1 ) && 'Martien de Jong' === get_userdata( $uid1 )->display_name && 'pgt-martien' === get_userdata( $uid1 )->user_login, 'creates the placeholder user, stores the address, switches on' );
ok( 'pgt-martien@researchers.invalid' === get_userdata( $uid1 )->user_email, 'the WordPress user email is a placeholder, not the address' );
list( $ok2 ) = pgt_set_contact( 'sjoerd', '', true );
ok( ! $ok2 && ! pgt_contact_active( 202 ), 'on without an address is refused' );
list( $ok3 ) = pgt_set_contact( 'nobody', 'a@example.org', true ); list( $ok4 ) = pgt_set_contact( 'frank', 'not-an-email', true );
ok( ! $ok3 && ! $ok4, 'unknown person and an invalid address are refused' );
list( $ok5 ) = pgt_set_contact( 'frank', '', false );
ok( $ok5 && ! pgt_contact_active( 201 ) && 'frank.private@example.net' === pgr_known_email( 201 ), 'switching off keeps the stored address' );
$rows = pgt_admin_rows(); $adm = json_encode( $rows );
ok( 5 === count( $rows ) && false === strpos( $adm, 'frank.private' ) && false !== strpos( $adm, 'f***@example.net' ), 'the admin table shows a masked address only' );

echo "team contact: the static pages\n";
$pages = dirname( $theme, 3 ) . '/people/';
foreach ( array( 'martien', 'frank', 'lessy', 'simitia', 'sjoerd' ) as $s ) {
	$h = is_readable( $pages . $s . '/index.html' ) ? file_get_contents( $pages . $s . '/index.html' ) : '';
	ok( false !== strpos( $h, 'id="pgt-contact"' ) && false !== strpos( $h, 'data-slug="' . $s . '"' ), "$s page has the mount (hidden until the server says on)" );
}
$h = file_get_contents( $pages . 'frank/index.html' );
ok( 1 === preg_match( '#/wp-json/pg/v1/team-contact/#', $h ) && false === strpos( $h, 'frank.private' ), 'the page script talks to the REST endpoint, no address in the page' );
ok( false === preg_match( '#value="[^"]*@#', $h ) || 0 === preg_match( '#<input[^>]*value="[^"]*@[^"]*"#', $h ), 'no pre-filled address in the static page' );
$real = json_decode( file_get_contents( dirname( $theme ) . '/people.json' ), true )['people'];
ok( isset( $real['martien'], $real['frank'], $real['lessy'], $real['simitia'] ) && 'Sandra' === ( $real['simitia']['aka'] ?? '' ), 'people.json has martien, frank, lessy and simitia (Sandra)' );

echo $failures ? "\n$failures FAILED\n" : "\nall passed\n";
exit( $failures ? 1 : 0 );

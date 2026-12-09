<?php
/**
 * Standalone test for the security RESEARCHER layer (inc/security-experts/researchers.php,
 * researcher-contact.php, researcher-pages.php and the researcher branches of data/render/api):
 * consent-export import rules, DRAFT-only profiles, credit rendering (no shield, no "accepting",
 * no engagement heading when contact is off), the contact relay (headers, sink, rate limits, truthful text),
 * staff-reviewed edits, the invitation token and the listing-only login block. WordPress is stubbed in memory.
 *
 * Run with: php tests/test-2026-security-researchers.php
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
function prospergenics_spam_protection_fields() { return '<input type="hidden" name="pg_form_time" value="1" />'; }
function prospergenics_client_ip() { return '203.0.113.9'; }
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
foreach ( array( 'schema', 'data', 'api', 'render', 'researchers', 'researcher-contact', 'researcher-pages', 'researcher-health' ) as $f ) { require $theme . $f . '.php'; }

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

// ───────────── import: parse ─────────────
echo "import parse\n";
$csv = "\xEF\xBB\xBFemail,name,creditName,listing,recommendation,call,anonymous,sourceMessageId,note,batchId,updatedAt,slug,creditLine,contact,mode\r\n"
	. "kitty@example.com,Teuku R,Kitty,yes,yes,no,no,INBOX 6051,\"two, lines\",3,2026-12-08T16:05:00Z,kitty,Independent Security Researcher,yes,listing\r\n"
	. "fz@example.com,Fauzi S,FAUZI SUSANTO,yes,yes,yes,no,INBOX 5879,,3,2026-12-08T16:05:00Z,fauzi,,,\r\n"
	. "anon@example.com,Anon,,yes,yes,no,yes,INBOX 1,,3,2026-12-08T16:05:00Z,anon,,,\r\n"
	. "unk@example.com,Unk,Unk,unknown,no,no,no,INBOX 2,,3,2026-12-08T16:05:00Z,unk,,,\r\n"
	. "formula@example.com,F,'=SUM(A1),yes,no,no,no,INBOX 3,,3,2026-12-08T16:05:00Z,formula,,,\r\n"
	. "noslug@example.com,No Slug,No Slug,yes,no,no,no,INBOX 4,,3,2026-12-08T16:05:00Z,,,,\r\n";
list( $rows, $err ) = pgr_import_parse( $csv );
ok( ! $err && 6 === count( $rows ), 'CSV with BOM and quoted commas: 6 rows' );
ok( 'Kitty' === $rows[0]['creditname'] && 'INBOX 6051' === $rows[0]['source'] && 'two, lines' === $rows[0]['note'], 'columns map to canonical keys' );
ok( '=SUM(A1)' === $rows[4]['creditname'], 'the export\'s formula-guard apostrophe is removed again' );
$json = json_encode( array( 'generatedAt' => 'x', 'count' => 1, 'people' => array( array( 'email' => 'a@example.com', 'name' => 'A', 'creditName' => 'Abyan', 'listing' => 'yes', 'anonymous' => false, 'slug' => 'abyan' ) ) ) );
list( $jr ) = pgr_import_parse( $json );
ok( 1 === count( $jr ) && 'Abyan' === $jr[0]['creditname'] && 'no' === $jr[0]['anonymous'], 'JengoMail JSON shape {people:[...]} is understood' );
list( , $e2 ) = pgr_import_parse( '   ' );
ok( ! empty( $e2 ), 'an empty file is an error' );

// ───────────── import: plan ─────────────
echo "import plan\n";
$env = array(
	'slug_owner'  => function ( $slug ) {
		if ( 'live-one' === $slug ) { return array( 'uid' => 50, 'researcher' => true, 'status' => 'live' ); }
		if ( 'draft-one' === $slug ) { return array( 'uid' => 51, 'researcher' => true, 'status' => 'draft' ); }
		if ( 'taken' === $slug ) { return array( 'uid' => 52, 'researcher' => false, 'status' => 'live' ); }
		return null;
	},
	'email_owner' => function ( $email ) { return 'busy@example.com' === $email ? 77 : 0; },
);
$plan = pgr_import_plan( $rows, array(), $env );
$by   = array(); foreach ( $plan as $p ) { $by[ $p['slug'] ?: $p['label'] ]= $p; }
ok( 'create' === $by['kitty']['action'], 'Kitty: create' );
ok( 'Kitty' === $by['kitty']['data']['name'] && 'Independent Security Researcher' === $by['kitty']['data']['credit_line'], 'Kitty: exact credit name and credit line (two lines)' );
ok( 'FAUZI SUSANTO' === $by['fauzi']['data']['name'], 'credit name keeps the capitals as written' );
ok( 'Security researcher' === $by['fauzi']['data']['credit_line'], 'default credit line is "Security researcher"' );
ok( false === $by['fauzi']['data']['contact'] && 'listing' === $by['fauzi']['data']['mode'], 'contact OFF and mode listing by default, even with recommendation yes' );
ok( true === $by['kitty']['data']['contact'], 'contact only ON when the column says yes' );
ok( 'skip' === $by['anon']['action'] && false !== stripos( $by['anon']['reason'], 'anonymous' ), 'anonymous: skipped, never a profile' );
ok( 'skip' === $by['unk']['action'], 'listing unknown: skipped (unknown is never a yes)' );
ok( 'skip' === $by['No Slug']['action'] && false !== strpos( $by['No Slug']['reason'], 'suggestion: no-slug' ), 'missing slug: skipped with a suggestion, never invented' );
ok( false !== strpos( $by['fauzi']['data']['story'], 'FAUZI SUSANTO reported security issues' ), 'default credit text uses the credit name' );
ok( 'two, lines' === $by['kitty']['data']['note'], 'note kept' );

$extra = array(
	array( 'creditname' => 'A', 'listing' => 'yes', 'slug' => 'live-one' ),
	array( 'creditname' => 'B', 'listing' => 'yes', 'slug' => 'draft-one' ),
	array( 'creditname' => 'C', 'listing' => 'yes', 'slug' => 'taken' ),
	array( 'creditname' => 'D', 'listing' => 'yes', 'slug' => 'dd', 'contact' => 'yes' ),
	array( 'creditname' => 'E', 'listing' => 'yes', 'slug' => 'ee', 'mode' => 'account', 'email' => 'busy@example.com' ),
	array( 'creditname' => 'F', 'listing' => 'yes', 'slug' => 'ff', 'mode' => 'account', 'email' => 'f@example.com' ),
	array( 'creditname' => 'G', 'listing' => 'yes', 'slug' => 'ff' ),
	array( 'creditname' => 'H', 'listing' => 'yes', 'slug' => 'Bad Slug!' ),
	array( 'creditname' => 'I', 'listing' => 'yes', 'slug' => 'category' ),
	array( 'creditname' => 'J', 'listing' => 'yes', 'slug' => 'jj', 'email' => 'not-an-email' ),
	array( 'name' => 'Header Name Only', 'listing' => 'yes', 'slug' => 'hh' ),
);
$p2 = pgr_import_plan( $extra, array( 'default_story' => 'Thanks {name}.' ), $env );
$a  = array_column( $p2, 'action' );
ok( array( 'skip', 'update', 'skip', 'skip', 'skip', 'create', 'skip', 'skip', 'skip', 'skip', 'skip' ) === $a, 'live profile never overwritten, draft updated, foreign slug / contact without email / colliding account email / duplicate / bad / reserved slug / bad email / header name skipped' );
ok( 'Thanks F.' === $p2[5]['data']['story'], 'story default is configurable' );

// ───────────── save rules, working copy, review flow ─────────────
echo "researcher save rules and review\n";
mk_researcher( 10, 'test-a', 'Test Researcher A', 'Security researcher', array( 'contact' => true, 'email' => 'real-a@example.org', 'live' => true ) );
mk_researcher( 11, 'test-b', 'Test Researcher B', 'Independent Security Researcher', array( 'live' => true ) );
mk_researcher( 12, 'test-draft', 'Draft Person', 'Security researcher', array() );
list( , $errs ) = pgse_save_profile( 10, array( 'disclosures' => array( array( 'title' => 'Leaky endpoint /api/x', 'year' => '2026' ) ), 'engagements' => array( array( 'title' => 'Hire me' ) ), 'accepting' => true ) );
ok( ! $errs, 'blocked keys do not error' );
ok( array() === pgse_get_profile( 10 )['disclosures'] && array() === pgse_get_profile( 10 )['engagements'], 'a researcher can never store disclosures or engagements (editor, REST, MCP all go through this)' );
list( , $errs ) = pgse_save_profile( 10, array( 'links' => array( array( 'label' => 'x', 'url' => 'javascript:alert(1)' ) ) ) );
ok( ! empty( $errs['links'] ), 'javascript: link rejected' );
list( , $errs ) = pgse_save_profile( 10, array( 'links' => array( array( 'label' => 'mail', 'url' => 'mailto:a@b.com' ) ) ) );
ok( ! empty( $errs['links'] ), 'mailto: link rejected (no email through links)' );
$live_story = pgse_get_profile( 10 )['story'];
list( $merged ) = pgse_save_profile( 10, array( 'story' => 'New text by the person.', 'bio' => 'Bug hunter.', 'links' => array( array( 'label' => 'GitHub', 'url' => 'https://github.com/test' ) ) ) );
ok( 'New text by the person.' === $merged['story'], 'the editor sees the new text' );
ok( $live_story === pgse_get_profile( 10 )['story'], 'the public (approved) copy is unchanged until staff publish' );
ok( $live_story === pgse_public( 'test-a' )['story'], 'pgse_public still shows the old text' );
ok( 'draft' === pgse_changes_state( 10 ), 'edits wait as draft' );
ok( 'New text by the person.' === pgse_api_get_profile( 10 )['profile']['story'] && 'draft' === pgse_api_get_profile( 10 )['changes'], 'the editor API returns the working copy and the changes state' );
pgse_submit_for_review( 10 );
ok( 'pending' === pgse_changes_state( 10 ) && 'live' === pgse_status( 10 ), 'submitting sends the edits for review; the page stays live' );
ok( pgse_publish_changes( 10 ) && 'New text by the person.' === pgse_public( 'test-a' )['story'] && '' === pgse_changes_state( 10 ), 'staff publish: public text updates' );
pgse_save_profile( 10, array( 'story' => 'Second edit.' ) );
pgse_discard_changes( 10 );
ok( 'New text by the person.' === pgse_public( 'test-a' )['story'] && '' === pgse_changes_state( 10 ), 'staff discard: the published text stays' );
pgse_save_profile( 10, array( 'story' => 'Edit then offline.' ) );
pgse_unpublish( 10 );
ok( 'Edit then offline.' === pgse_get_profile( 10 )['story'] && 'draft' === pgse_status( 10 ), 'taking the page offline keeps the latest working text' );
update_user_meta( 10, '_pg_is_expert', '1' );
ok( array() === pgse_missing_for_review( pgse_get_profile( 10 ), 'researcher' ), 'a researcher needs only a credit line and credit text' );
ok( ! empty( pgse_missing_for_review( pgse_empty_profile(), 'researcher' ) ) && count( pgse_missing_for_review( pgse_empty_profile(), 'expert' ) ) > 2, 'experts still need the full set' );
ok( 'no-inbox' === ( pgse_api_requests( 10 )['requests'] === array() ? 'no-inbox' : 'inbox' ) && is_wp_error( pgse_api_request( 10, 1 ) ) && is_wp_error( pgse_api_respond( 10, 1, 'accepted', 'hi' ) ), 'researchers have no inbox and cannot reply from the site' );

// ───────────── public view model and drafts ─────────────
echo "public view\n";
ok( null === pgse_public( 'test-draft' ), 'a DRAFT researcher is not publicly reachable (pgse_public = null)' );
$pub = pgse_public( 'test-a' );
ok( 'researcher' === $pub['kind'] && false === $pub['verified'] && false === $pub['accepting'], 'researcher: kind set, never verified, never accepting' );
ok( true === $pub['contact'], 'contact ON + known email: contact active' );
ok( false === pgse_public( 'test-b' )['contact'], 'contact default OFF' );
ok( 'https://www.example.org/security-researchers/test-a/' === $pub['url'], 'researcher url under /security-researchers/' );
mk_researcher( 13, 'no-email', 'No Email', 'Security researcher', array( 'contact' => true, 'live' => true ) );
ok( false === pgse_public( 'no-email' )['contact'], 'contact switched on but no address: form stays hidden' );
mk_user( 20, 'mara', 'Mara Expert' );
update_user_meta( 20, '_pg_expert_slug', 'mara' ); update_user_meta( 20, '_pg_expert_categories', json_encode( array( 'security' ) ) );
pgse_save_profile( 20, array( 'headline' => 'Offensive security', 'story' => 'Story', 'quote' => 'Q', 'focus' => array( array( 'title' => 'T', 'text' => 'x' ) ), 'engagements' => array( array( 'title' => 'Pentest', 'when' => '5d', 'text' => 'y' ) ), 'accepting' => true ) );
update_user_meta( 20, '_pg_is_expert', '1' );
$ex = pgse_public( 'mara' );
ok( 'expert' === $ex['kind'] && true === $ex['contact'], 'regular expert unchanged: kind expert, contact follows accepting' );
update_user_meta( 20, '_pgse_verified', json_encode( array( 'expert' => true ) ) );

// ───────────── rendering ─────────────
echo "rendering\n";
pgse_save_profile( 11, array( 'location' => 'Somewhere' ) );
update_user_meta( 11, '_pg_is_expert', '1' );
$off  = pgse_public( 'test-b' );
$html = pgse_profile_html( $off );
ok( false === strpos( $html, 'Request an' ) && false === stripos( $html, 'engagement' ), 'contact OFF: no "Request an engagement", no engagement words' );
ok( false === strpos( $html, '<form' ) && false === strpos( $html, 'id="request"' ), 'contact OFF: no form at all' );
ok( false === stripos( $html, 'accepting' ) && false === stripos( $html, 'not taking new requests' ), 'contact OFF: no accepting claim' );
ok( false === stripos( $html, 'verified' ) && false === strpos( $html, 'se-shield' ), 'researcher: never the Verified shield or word' );
ok( false === stripos( $html, 'brokered' ) && false === stripos( $html, 'Security expert' ), 'no "brokered by ProsperGenics" and no "Security expert" label' );
ok( false !== strpos( $html, '<h1>Test Researcher B</h1>' ) && false !== strpos( $html, 'Independent Security Researcher' ) && false === strpos( $html, 'se-eyebrow' ), 'credit name and credit line; a credit line that says it replaces the label (no second "Security researcher")' );
ok( false !== strpos( $html, 'All security researchers' ), 'back link goes to the researchers page' );
$ld = json_encode( pgse_jsonld( $off ) );
ok( false === strpos( $ld, 'memberOf' ) && false === strpos( $ld, 'hasCredential' ) && 0 === preg_match( '/[\w.+-]+@[\w-]+\.[\w.-]+/', $ld ), 'JSON-LD: no memberOf, no credentials, no email-like text' );
update_user_meta( 11, '_pgse_verified', json_encode( array( 'expert' => true, 'certs' => array( 'x|y' ) ) ) );
ok( false === pgse_public( 'test-b' )['verified'], 'even a stray verified flag never shows on a researcher' );

$on   = pgse_public( 'test-a' );
$html = pgse_profile_html( $on );
ok( false !== strpos( $html, 'id="request"' ) && false !== strpos( $html, 'name="expert"' ) && false !== strpos( $html, 'Get in <span' ), 'contact ON: form present' );
ok( false !== strpos( $html, 'info@prospergenics.com' ) && false !== stripos( $html, 'nobody else receives it' ) && false !== stripos( $html, 'email address is shared with Test Researcher A' ), 'contact ON: the form says what happens (relay, nobody else, visitor address shared with the researcher)' );
ok( false === stripos( $html, 'copy stays' ) && false === strpos( $html, 'and the ProsperGenics team.</label>' ) && false !== strpos( $html, 'shared with Test Researcher A.</label>' ), 'contact ON: no team copy in the intro, and the consent names only the researcher' );
ok( false !== strpos( $html, 'What we keep' ) && false !== strpos( $html, 'delete the message and your address' ) && false !== strpos( $html, '30 days' ) && false !== strpos( $html, '12 months' ), 'contact ON: the privacy text states what is kept (metadata 12 months, failed messages 30 days)' );
ok( false === strpos( $html, 'This request goes to this expert only' ) && false === stripos( $html, 'not shared with anyone else' ), 'contact ON: the expert wording "goes to this expert only" is not used' );
ok( false === strpos( $html, 'real-a@example.org' ) && false === strpos( json_encode( pgse_jsonld( $on ) ), 'real-a@example.org' ), 'the researcher\'s known email is nowhere in the HTML or JSON-LD' );
ok( false === strpos( json_encode( $on ), 'real-a@example.org' ), 'nor in the public view model' );
ok( false !== strpos( $html, 'href="https://github.com/test"' ) && false !== strpos( $html, 'nofollow' ), 'links the person gave are shown (https, nofollow)' );
$exh = pgse_profile_html( pgse_public( 'mara' ) );
ok( false !== strpos( $exh, 'Request an' ) && false !== strpos( $exh, 'Security expert' ), 'regression: the expert page still renders as before' );

// ───────────── researchers page ─────────────
echo "researchers page\n";
$cards = pgr_public_researchers();
ok( isset( $cards['test-a'], $cards['test-b'] ) && ! isset( $cards['test-draft'] ) && ! isset( $cards['mara'] ), 'cards: approved researchers only (no draft, no expert)' );
$idx = pgr_index_html( $cards );
ok( false !== strpos( $idx, 'href="https://www.example.org/security-researchers/test-a/"' ) && false !== strpos( $idx, 'Test Researcher B' ), 'every card links to its profile' );
ok( 0 === preg_match( '/[\w.+-]+@[\w-]+\.[\w.-]+/', str_replace( 'info@martiendejong.nl', '', $idx ) ) && false === strpos( $idx, 'real-a' ), 'no researcher email on the researchers page (only the public report address)' );
ok( false !== strpos( pgr_index_html( array() ), 'No researchers are listed yet' ), 'empty state' );

// ───────────── credit details: areas, handle, timeline, stats, chips (as in the approved mockups) ─────────────
echo "credit details\n";
mk_researcher( 30, 'abyan', 'Abyan', 'Security researcher', array( 'live' => true, 'contact' => true, 'email' => 'abyan-real@example.org' ) );
pgse_save_profile( 30, array( 'areas' => array( array( 'title' => 'Authorization in the MCP tools', 'critical' => true ) ), 'handle' => '@abyanarr' ), true );
mk_researcher( 31, 'kitty', 'Kitty', 'Independent Security Researcher', array( 'live' => true ) );
pgse_save_profile( 31, array( 'areas' => pgr_parse_areas( 'Account merge confirmation; Two-factor enforcement at sign-in; Resource permission grants' ) ), true );
mk_researcher( 32, 'momonom207', 'momonom207', 'Security researcher', array( 'live' => true ) );
pgse_save_profile( 32, array( 'areas' => pgr_parse_areas( 'Credential exposure in the permission endpoints; MQTT broker default; SDK transport security; Deployment defaults; Fifth thing' ) ), true );
$ab = pgse_profile_html( pgse_public( 'abyan' ) );
ok( false !== strpos( $ab, '<b>Handle:</b> @abyanarr' ) && false !== strpos( $ab, '<b>Credited:</b> December 2026' ) && false !== strpos( $ab, '<b>Product:</b> IAM System' ), 'meta line: handle, credited month, product' );
ok( false !== strpos( $ab, '<strong>1</strong><span>credited finding</span>' ) && false !== strpos( $ab, '<strong>December 2026</strong><span>when we were told</span>' ), 'stats strip: true count (singular) and the month' );
ok( false !== strpos( $ab, 'Credited <span class="se-accent">for</span>' ) && false !== strpos( $ab, '<span class="se-yr">2026</span><h3>Authorization in the MCP tools<span class="se-sev se-crit">Critical</span><span class="se-self-tag se-ok">fixed</span>' ), 'timeline: year, title, Critical flag, fixed badge' );
$ki = pgse_profile_html( pgse_public( 'kitty' ) );
ok( false !== strpos( $ki, '<strong>3</strong><span>credited findings</span>' ) && 3 === substr_count( $ki, 'class="se-self-tag se-ok">fixed' ) && false === strpos( $ki, 'se-sev' ) && false === strpos( $ki, 'id="request"' ) && false === strpos( $ki, 'Get in touch' ), 'Kitty (contact off): 3 findings, no critical badge, no button, no form' );
ok( false !== strpos( $ki, 'The <span class="se-accent">story</span>' ), 'the story heading is "The story" as in the mockup' );
ok( false !== strpos( $ab, 'Get in touch' ) && false !== strpos( $ab, 'id="request"' ), 'contact on: button and form' );
ok( false === stripos( $ab . $ki, 'verified' ) && false === stripos( $ab . $ki, 'brokered' ), 'no Verified, no brokered' );
list( , $e1 ) = pgse_save_profile( 31, array( 'areas' => array( array( 'title' => 'Hacked' ) ), 'handle' => '@x' ) ); // not staff
ok( 3 === count( pgse_get_profile( 31 )['areas'] ) && '' === pgse_get_profile( 31 )['handle'], 'the person (editor/REST/MCP) cannot change what they are credited for' );
$cards3 = pgr_public_researchers();
ok( 'Abyan (@abyanarr)' === $cards3['abyan']['name'] && true === $cards3['abyan']['contact'] && false === $cards3['kitty']['contact'], 'cards: name with handle, contact flag only where contact is on' );
$idx3 = pgr_index_html( $cards3 );
ok( count( array_filter( array_column( $cards3, 'contact' ) ) ) === substr_count( $idx3, 'Contact available' ) && 2 === substr_count( $idx3, 'Contact available' ), 'overview: the "Contact available" marker exactly on the cards with contact on' );
$mm = $idx3; $mm = substr( $mm, strpos( $mm, 'security-researchers/momonom207/' ) ); $mm = substr( $mm, 0, strpos( $mm, '</a>' ) );
ok( 4 === substr_count( $mm, '<span class="chip">' ), 'overview: up to 4 area chips (the fifth is cut)' );
ok( false !== strpos( $idx3, count( $cards3 ) . '</b> credited researchers' ) && false !== strpos( $idx3, 'Found a security' ) && false !== strpos( $idx3, 'prefer to stay anonymous' ), 'overview: count line, anonymous thanks, report block' );
list( $pa ) = pgr_import_parse( "slug,creditName,listing,creditLine,areas,handle\nabyan,Abyan,yes,Security researcher,\"Authorization in the MCP tools (critical); Device permissions\",@abyanarr\n" );
$pl = pgr_import_plan( $pa, array(), array( 'slug_owner' => function () { return null; }, 'email_owner' => function () { return 0; } ) );
ok( 'create' === $pl[0]['action'] && 2 === count( $pl[0]['data']['areas'] ) && true === $pl[0]['data']['areas'][0]['critical'] && 'Authorization in the MCP tools' === $pl[0]['data']['areas'][0]['title'] && '@abyanarr' === $pl[0]['data']['handle'], 'import: areas column (semicolons, (critical) flag) and handle' );
ok( 1 === PGR_RATE_PER_VISITOR_DAY && 10 === PGR_RATE_PER_RESEARCHER_DAY && 30 === PGR_RATE_GLOBAL_HOUR, 'limits: 10 per researcher per day, 1 per visitor address per day, 30 per hour' );

// ───────────── contact relay ─────────────
echo "contact relay\n";
$clean = array( 'name' => "Eve\r\nBcc: spy@example.com", 'email' => 'visitor@example.com', 'company' => 'Acme', 'message' => 'Hello, we need a pentest for our new app.' );
list( $subj, $body, $hdr ) = pgr_relay_message( 'Test Researcher A', $clean );
ok( false === strpos( $subj, "\n" ) && false === strpos( $subj, "\r" ), 'subject has no line breaks (no header injection)' );
ok( 1 === count( $hdr ) && 0 === strpos( $hdr[0], 'Reply-To: ' ) && false === strpos( $hdr[0], "\n" ) && false !== strpos( $hdr[0], '<visitor@example.com>' ), 'exactly one header, Reply-To = the visitor, no injected Bcc' );
ok( false !== strpos( $body, 'visitor@example.com' ) && false !== strpos( $body, 'info@prospergenics.com' ), 'body names the sender address and the ProsperGenics contact' );
ok( false !== strpos( $body, 'Nobody else received this message' ) && false === stripos( $body, 'copy' ), 'the mail tells the researcher that nobody else got it (no team copy)' );
ok( 'info@prospergenics.com' === pgr_relay_from(), 'From info@prospergenics.com' );

// sink
ok( '' === pgr_mail_sink(), 'no sink on a live host' );
$GLOBALS['home'] = 'https://test.prospergenics.com/';
ok( 'info@martiendejong.nl' === pgr_mail_sink(), 'on test.prospergenics.com every researcher mail is redirected to info@martiendejong.nl' );
list( $sto, $sts, $stb ) = pgr_apply_sink( 'real-a@example.org', 'Subject', 'Body' );
ok( 'info@martiendejong.nl' === $sto && false !== strpos( $sts, 'r***@example.org' ) && false === strpos( $sts . $stb, 'real-a@example.org' ), 'sink: recipient replaced, real address masked, never printed in full' );

// full relay through the stubs (test host = sink)
$GLOBALS['mails'] = array();
$vis = array( 'name' => 'Eve', 'email' => 'visitor@example.com', 'company' => 'Acme', 'message' => 'Hello, we need a pentest for our new app.' );
$out = pgr_relay_submit( $vis, 10 );
ok( 'sent' === $out['status'] && 1 === count( $GLOBALS['mails'] ), 'relay is ONE message to the researcher (no Bcc, no team copy)' );
ok( 'pgr_relay' === $GLOBALS['mails'][0]['type'] && 'info@martiendejong.nl' === $GLOBALS['mails'][0]['to'], 'on the test host the mail went to the test inbox, not to the researcher' );
ok( ! preg_grep( '/^Bcc:/i', $GLOBALS['mails'][0]['headers'] ), 'no Bcc header at all' );
ok( false === strpos( json_encode( $GLOBALS['mails'] ), 'real-a@example.org' ), 'the researcher\'s real address does not appear in any outgoing test mail' );
$row = $GLOBALS['wpdb']->rows[ $out['row'] ];
ok( 'sent' === $row['status'] && null === $row['payload'] && 1 === $row['attempts'] && 0 === strpos( $row['message_id'], '<pgr.' ), 'success: the message is wiped, status sent, message id and attempt kept' );
ok( false === strpos( json_encode( $row ), 'visitor@example.com' ) && false === strpos( json_encode( $row ), 'pentest' ), 'success: no visitor address and no message text in the log row' );
$GLOBALS['home'] = 'https://www.example.org/';
$GLOBALS['mails'] = array();
pgr_relay_submit( $vis, 10 );
ok( 'real-a@example.org' === $GLOBALS['mails'][0]['to'] && 1 === count( $GLOBALS['mails'] ) && ! preg_grep( '/^Bcc:/i', $GLOBALS['mails'][0]['headers'] ), 'live host: one mail to the known address, nothing else' );
$GLOBALS['mails'] = array();
$res = pgr_relay_submit( $vis, 11 );
ok( 'failed' === $res['status'] && ! preg_grep( '/pgr_relay$/', array_column( $GLOBALS['mails'], 'type' ) ), 'contact OFF (or no address): nothing is relayed' );
$GLOBALS['wpdb']->rows = array(); $GLOBALS['mails'] = array();
$sp = pgr_relay_submit( $vis, 10, array( 'honeypot filled' ) );
ok( 'spam' === $sp['status'] && ! $GLOBALS['mails'] && null === $GLOBALS['wpdb']->rows[ $sp['row'] ]['payload'], 'spam-flagged: not relayed and not kept' );

// failure: the full message is kept, the admin is told without the content, staff can retry, forward, discard; purge
echo "relay failure, retry, retention\n";
$GLOBALS['mails'] = array(); $GLOBALS['mail_fail'] = true;
$f = pgr_relay_submit( $vis, 10 );
$frow = $GLOBALS['wpdb']->rows[ $f['row'] ];
ok( 'failed' === $f['status'] && 'failed' === $frow['status'] && false !== strpos( (string) $frow['payload'], 'pentest' ) && false !== strpos( (string) $frow['payload'], 'visitor@example.com' ), 'failure: status failed and the full payload is kept for staff' );
$admin = array_values( array_filter( $GLOBALS['mails'], function ( $m ) { return 'pgr_relay_failed' === $m['type']; } ) );
ok( 1 === count( $admin ) && 'admin@example.org' === $admin[0]['to'] && false === strpos( $admin[0]['subject'] . $admin[0]['body'], 'pentest' ) && false === strpos( $admin[0]['subject'] . $admin[0]['body'], 'visitor@example.com' ) && false !== strpos( $admin[0]['subject'], 'see the log' ), 'failure: the admin is mailed "relay failed, see log" without the content' );
ok( 1 === count( pgr_failed_relays() ), 'failed list holds it' );
list( $okr ) = pgr_relay_retry( $f['row'] );
ok( ! $okr && 'failed' === $GLOBALS['wpdb']->rows[ $f['row'] ]['status'] && 2 === $GLOBALS['wpdb']->rows[ $f['row'] ]['attempts'], 'retry while the mail server still refuses: stays failed, attempts counted' );
$GLOBALS['mail_fail'] = false; $GLOBALS['mails'] = array();
list( $okr ) = pgr_relay_retry( $f['row'] );
$frow = $GLOBALS['wpdb']->rows[ $f['row'] ];
ok( $okr && 'sent' === $frow['status'] && null === $frow['payload'] && 3 === $frow['attempts'], 'retry succeeds: sent and the message is wiped' );
$f2 = null; $GLOBALS['mail_fail'] = true; $f2 = pgr_relay_submit( $vis, 10 ); $GLOBALS['mail_fail'] = false; $GLOBALS['mails'] = array();
list( $fo ) = pgr_relay_forward( $f2['row'], 'staff@example.org' );
ok( $fo && 'staff@example.org' === $GLOBALS['mails'][0]['to'] && false !== strpos( $GLOBALS['mails'][0]['body'], 'pentest' ), 'staff can forward a failed message to themselves' );
ok( pgr_relay_discard( $f2['row'] ) && null === $GLOBALS['wpdb']->rows[ $f2['row'] ]['payload'] && 'discarded' === $GLOBALS['wpdb']->rows[ $f2['row'] ]['status'], 'staff can discard it' );
// retention
$GLOBALS['wpdb']->rows = array();
$now = 1800000000;
foreach ( array( 'young' => 5, 'old' => 31, 'ancient' => 400 ) as $k => $days ) {
	$GLOBALS['wpdb']->insert( 't', array( 'created_gmt' => gmdate( 'Y-m-d H:i:s', $now - $days * 86400 ), 'status' => 'failed', 'payload' => '{"x":1}' ) );
}
pgr_relay_purge( $now );
$left = array_values( $GLOBALS['wpdb']->rows );
ok( 2 === count( $left ) && null !== $left[0]['payload'] && null === $left[1]['payload'], 'purge: a failed payload is wiped after 30 days, the metadata row after 12 months' );

// avatar, health, guard form
echo "avatar, health and guard
";
$cards2 = pgr_public_researchers();
ok( false !== strpos( pgr_index_html( $cards2 ), 'researcher-avatar.svg' ) && false !== strpos( pgr_index_html( $cards2 ), 'Anonymous security researcher' ), 'cards use the anonymous avatar with an alt text' );
$ph = pgse_profile_html( pgse_public( 'test-b' ) );
ok( false !== strpos( $ph, 'researcher-avatar.svg' ) && false !== strpos( $ph, 'alt="Anonymous security researcher (no photo provided)"' ) && false === strpos( $ph, 'se-p-initial' ), 'the profile portrait is the avatar, with alt text' );
ok( false === strpos( json_encode( pgse_jsonld( pgse_public( 'test-b' ) ) ), 'avatar' ), 'the placeholder is not published as the person image in JSON-LD' );
ok( 'never' === pgr_health_status( array(), 1000000 ) && 'ok' === pgr_health_status( array( array( 'time' => gmdate( 'c', 999000 ), 'ok' => true ) ), 1000000 ) && 'failing' === pgr_health_status( array( array( 'time' => gmdate( 'c', 999000 ), 'ok' => false ) ), 1000000 ) && 'stale' === pgr_health_status( array( array( 'time' => gmdate( 'c', 1000 ), 'ok' => true ) ), 1000000 ), 'health status: never, ok, failing, stale' );
$GLOBALS['mails'] = array();
$h = pgr_health_run();
ok( $h['ok'] && 'info@prospergenics.com' === $h['from'] && 1 === count( pgr_health_log() ) && 'pgr_health' === $GLOBALS['mails'][0]['type'], 'health run: mail sent from info@, outcome logged' );
$flag = pgr_contact_form_html( $on, array( 'flagged' => 'This message was categorized as spam.' ) );
ok( false !== strpos( $flag, 'categorized as spam' ) && false !== strpos( $flag, 'pgr_confirm_send' ), 'guard: a flagged message shows the notice and a send-anyway confirmation' );
ok( false === strpos( pgr_contact_form_html( $on, array() ), 'pgr_confirm_send' ), 'no guard, no extra confirmation' );

// rate limits
$GLOBALS['transients'] = array();
ok( '' === pgr_rate_check( 10, 'v@example.com' ), 'rate: first message fine' );
for ( $i = 0; $i < PGR_RATE_PER_VISITOR_DAY; $i++ ) { pgr_rate_check( 10, 'v@example.com', true ); }
ok( '' !== pgr_rate_check( 10, 'v@example.com' ) && '' === pgr_rate_check( 10, 'other@example.com' ), 'rate: per visitor address per day' );
$GLOBALS['transients'] = array();
for ( $i = 0; $i < PGR_RATE_PER_RESEARCHER_DAY; $i++ ) { pgr_rate_check( 10, 'v' . $i . '@example.com', true ); }
ok( '' !== pgr_rate_check( 10, 'new@example.com' ) && '' === pgr_rate_check( 11, 'new@example.com' ), 'rate: per researcher per day' );

// ───────────── invitation and login ─────────────
echo "invitation and login\n";
$tok = bin2hex( random_bytes( 8 ) );
$stored = json_encode( array( 'hash' => hash( 'sha256', $tok ), 'expires' => 2000 ) );
ok( pgr_invite_token_ok( $stored, $tok, 1999 ) && ! pgr_invite_token_ok( $stored, $tok, 2001 ) && ! pgr_invite_token_ok( $stored, 'wrong', 1999 ) && ! pgr_invite_token_ok( '', $tok, 1 ), 'invitation token: valid, expired, wrong, missing' );
list( $is, $ib ) = pgr_invite_message( 'Test Researcher A', 'https://x/join?u=1&t=abc', 'https://x/p' );
ok( false !== strpos( $ib, 'not fixed everywhere yet' ) && false !== strpos( $ib, 'looked at it' ) && false !== strpos( $ib, 'never shown on the page' ), 'invitation text: staff review, no technical details, email never shown' );
$user = new WP_User( array( 'ID' => 11, 'user_login' => 'pgr-test-b' ) );
$r = apply_filters( 'authenticate', $user );
ok( is_wp_error( $r ), 'listing-only researcher cannot log in' );
update_user_meta( 11, PGR_META_MODE, 'account' );
ok( ! is_wp_error( apply_filters( 'authenticate', $user ) ), 'account-mode researcher can log in' );
ok( 0 === apply_filters( 'determine_current_user', 12 ) && 11 === apply_filters( 'determine_current_user', 11 ), 'a cookie for a listing-only researcher counts as logged out; account mode keeps its session' );
ok( 'listing' === pgr_mode( 10 ) && 'listing' === pgr_mode( 999 ), 'mode defaults to listing' );

echo $failures ? "\n$failures FAILED\n" : "\nall passed\n";
exit( $failures ? 1 : 0 );

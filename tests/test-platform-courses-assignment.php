<?php
/**
 * Standalone tests for project assignments with mentor review (card #6463,
 * inc/courses/assignment.php):
 *   - sanitising: rubric items, ids, limits, "required" default, tags stripped, JSON round trip,
 *   - links: only http(s), no credentials, no scripts,
 *   - handing in: enrolment required, one record per learner and lesson, resubmitting after
 *     "changes requested", approved work is final, rate limit,
 *   - reviewing: only people who may edit the course, never your own work, feedback per rubric
 *     item, changes need written feedback, approving completes the lesson,
 *   - completion and certificate: a required assignment blocks "Mark as complete" and the
 *     certificate until approved; a non-required one does not,
 *   - the review queue, the learner and mentor HTML, the emails to the learner,
 *   - clean-up: deleting a lesson, a course or a user removes the submissions.
 *
 * Runs the real courses code against a tiny in-memory WordPress.
 *
 * Run with: php tests/test-platform-courses-assignment.php
 */

$root  = dirname( __DIR__ );
$theme = $root . '/wp-theme/prospergenics-2026';

$failures = 0;
function ok( $cond, $msg ) {
	global $failures;
	if ( $cond ) { echo "  PASS  $msg\n"; }
	else         { echo "  FAIL  $msg\n"; $failures++; }
}

// ────────────────────── in-memory WordPress ──────────────────────
define( 'ABSPATH', sys_get_temp_dir() . '/pg-courses-assignment-test/' );
define( 'MB_IN_BYTES', 1048576 );
define( 'KB_IN_BYTES', 1024 );
define( 'DAY_IN_SECONDS', 86400 );
$GLOBALS['hooks']      = array();
$GLOBALS['routes']     = array();
$GLOBALS['posts']      = array();
$GLOBALS['meta']       = array();
$GLOBALS['users']      = array();
$GLOBALS['caps']       = array();
$GLOBALS['transients'] = array();
$GLOBALS['me']         = 0;
$GLOBALS['next_id']    = 100;
$GLOBALS['mails']      = array();

function add_action( $hook, $cb, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $hook ][] = $cb; }
function add_filter( $hook, $cb, $prio = 10, $args = 1 ) { $GLOBALS['hooks'][ $hook ][] = $cb; }
function apply_filters( $hook, $value ) { return $value; }
function do_action( $hook, ...$args ) { if ( 'prospergenics_courses_assignment_reviewed' !== $hook ) { return; } foreach ( isset( $GLOBALS['hooks'][ $hook ] ) ? $GLOBALS['hooks'][ $hook ] : array() as $cb ) { if ( is_callable( $cb ) ) { call_user_func_array( $cb, $args ); } } }
function sanitize_title( $s ) { return trim( preg_replace( '/[^a-z0-9]+/', '-', strtolower( $s ) ), '-' ); }
function register_rest_route( $ns, $route, $args ) { $GLOBALS['routes'][ $ns . $route ] = $args; }
function get_current_user_id() { return $GLOBALS['me']; }
function is_user_logged_in() { return $GLOBALS['me'] > 0; }
function user_can( $user, $cap ) { $id = is_object( $user ) ? $user->ID : (int) $user; return ! empty( $GLOBALS['caps'][ $id ][ $cap ] ); }
function current_user_can( $cap ) { return user_can( $GLOBALS['me'], $cap ); }
function get_userdata( $id ) { return isset( $GLOBALS['users'][ (int) $id ] ) ? $GLOBALS['users'][ (int) $id ] : false; }
function get_user_by( $field, $v ) { foreach ( $GLOBALS['users'] as $u ) { if ( $u->user_email === $v ) { return $u; } } return false; }
function get_user_meta( $id, $k, $single = false ) { return ''; }
function delete_user_meta( $id, $k ) { return false; }
function wp_cache_get( $k, $g = '' ) { return false; }
function wp_cache_set( $k, $v, $g = '' ) { return true; }
function wp_cache_delete( $k, $g = '' ) { return true; }
function get_transient( $k ) { return isset( $GLOBALS['transients'][ $k ] ) ? $GLOBALS['transients'][ $k ] : false; }
function set_transient( $k, $v, $t = 0 ) { $GLOBALS['transients'][ $k ] = $v; return true; }
function home_url( $p = '/' ) { return 'https://example.test' . $p; }
function admin_url( $p = '' ) { return 'https://example.test/wp-admin/' . $p; }
function wp_date( $f, $t = null ) { return gmdate( $f, null === $t ? time() : $t ); }
function is_wp_error( $x ) { return $x instanceof WP_Error; }
function esc_html( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_attr( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function esc_url( $s ) { return (string) $s; }
function _n( $one, $many, $n, $d = '' ) { return 1 === (int) $n ? $one : $many; }
function wp_parse_url( $u ) { return parse_url( $u ); }
function esc_url_raw( $u, $p = null ) { return (string) $u; }
function esc_textarea( $s ) { return htmlspecialchars( (string) $s, ENT_QUOTES ); }
function sanitize_text_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function sanitize_textarea_field( $s ) { return trim( strip_tags( (string) $s ) ); }
function wp_strip_all_tags( $s ) { return strip_tags( (string) $s ); }
function prospergenics_profiles_send_mail( $to, $subject, $body, $type, $uid = 0 ) { if ( 'course_project_review' === $type ) { $GLOBALS['mails'][] = compact( 'to', 'subject', 'body', 'type' ); } return true; }
function wp_slash( $v ) { return is_string( $v ) ? addslashes( $v ) : $v; }
function wp_unslash( $v ) { return is_string( $v ) ? stripslashes( $v ) : $v; }
function wp_json_encode( $v, $f = 0 ) { return json_encode( $v, $f ); }
function trailingslashit( $s ) { return rtrim( $s, '/' ) . '/'; }
function get_permalink( $p ) { $p = get_post( $p ); return $p ? home_url( '/x/' . $p->post_name . '/' ) : ''; }
function get_post_field( $f, $p ) { $p = get_post( $p ); return $p ? $p->$f : ''; }
function wp_nonce_field( $a, $n, $r = true, $e = true ) { return '<input type="hidden" name="' . $n . '" value="nonce-' . $a . '" />'; }
function get_the_title( $p ) { $p = get_post( $p ); return $p ? $p->post_title : ''; }
function get_post( $p ) {
	if ( is_object( $p ) ) { return $p; }
	return isset( $GLOBALS['posts'][ (int) $p ] ) ? $GLOBALS['posts'][ (int) $p ] : null;
}
function get_post_type( $p ) { $p = get_post( $p ); return $p ? $p->post_type : false; }
function get_post_status( $p ) { $p = get_post( $p ); return $p ? $p->post_status : false; }
function get_post_meta( $id, $k, $single = false ) { return isset( $GLOBALS['meta'][ (int) $id ][ $k ] ) ? $GLOBALS['meta'][ (int) $id ][ $k ] : ''; }
// like WordPress: values are unslashed on the way in
function update_post_meta( $id, $k, $v ) { $GLOBALS['meta'][ (int) $id ][ $k ] = wp_unslash( $v ); return true; }
function delete_post_meta( $id, $k ) { unset( $GLOBALS['meta'][ (int) $id ][ $k ] ); return true; }
function wp_delete_post( $id, $force = false ) { unset( $GLOBALS['posts'][ (int) $id ], $GLOBALS['meta'][ (int) $id ] ); return true; }
function wp_insert_post( $a, $wp_error = false ) {
	$id = $GLOBALS['next_id']++;
	$GLOBALS['posts'][ $id ] = new WP_Post( array_merge( array( 'ID' => $id, 'post_title' => '', 'post_name' => '', 'post_parent' => 0, 'post_author' => 0, 'menu_order' => 0, 'post_status' => 'draft', 'post_date_gmt' => '2026-10-26 10:00:00' ), $a, array( 'ID' => $id ) ) );
	return $id;
}
function add_post( $id, $type, $parent = 0, $author = 0, $title = '', $status = 'publish' ) {
	$GLOBALS['posts'][ $id ] = new WP_Post( array( 'ID' => $id, 'post_type' => $type, 'post_parent' => $parent, 'post_author' => $author, 'post_title' => $title, 'post_name' => sanitize_title( $title ), 'post_status' => $status, 'menu_order' => $id, 'post_content' => '<p>Text</p>' ) );
}
function get_posts( $a ) {
	$out = array();
	foreach ( $GLOBALS['posts'] as $p ) {
		$types  = (array) $a['post_type'];
		$status = isset( $a['post_status'] ) ? $a['post_status'] : 'publish';
		if ( ! in_array( $p->post_type, $types, true ) ) { continue; }
		if ( 'any' !== $status && ! in_array( $p->post_status, (array) $status, true ) ) { continue; }
		if ( isset( $a['author'] ) && (int) $p->post_author !== (int) $a['author'] ) { continue; }
		if ( isset( $a['post_parent'] ) && (int) $p->post_parent !== (int) $a['post_parent'] ) { continue; }
		if ( isset( $a['name'] ) && $p->post_name !== $a['name'] ) { continue; }
		if ( isset( $a['meta_key'], $a['meta_value'] ) && (string) get_post_meta( $p->ID, $a['meta_key'] ) !== (string) $a['meta_value'] ) { continue; }
		foreach ( isset( $a['meta_query'] ) ? $a['meta_query'] : array() as $mq ) {
			$have = (string) get_post_meta( $p->ID, $mq['key'] );
			$want = array_map( 'strval', (array) $mq['value'] );
			if ( ! in_array( $have, $want, true ) ) { continue 2; }
		}
		if ( isset( $a['post_parent__in'] ) && ! in_array( (int) $p->post_parent, $a['post_parent__in'], true ) ) { continue; }
		$out[] = $p;
	}
	usort( $out, function ( $x, $y ) use ( $a ) {
		if ( isset( $a['meta_key'], $a['orderby'] ) && 'meta_value_num' === $a['orderby'] ) {
			$d = (int) get_post_meta( $x->ID, $a['meta_key'] ) - (int) get_post_meta( $y->ID, $a['meta_key'] );
			return 'DESC' === ( isset( $a['order'] ) ? $a['order'] : 'ASC' ) ? -$d : $d;
		}
		return $x->menu_order - $y->menu_order ?: $x->ID - $y->ID;
	} );
	if ( isset( $a['posts_per_page'] ) && $a['posts_per_page'] > 0 ) { $out = array_slice( $out, 0, $a['posts_per_page'] ); }
	return isset( $a['fields'] ) && 'ids' === $a['fields'] ? array_map( function ( $p ) { return $p->ID; }, $out ) : $out;
}
#[\AllowDynamicProperties]
class WP_Post {
	public function __construct( array $a ) { foreach ( $a as $k => $v ) { $this->$k = $v; } }
}
class WP_Error {
	public $code, $message, $data;
	public function __construct( $code = '', $msg = '', $data = null ) { $this->code = $code; $this->message = $msg; $this->data = $data; }
	public function get_error_code() { return $this->code; }
}
class WP_REST_Response {
	public $data, $status;
	public function __construct( $data = null, $status = 200 ) { $this->data = $data; $this->status = $status; }
}
class WP_REST_Request implements ArrayAccess {
	private $p = array();
	private $m;
	public function __construct( $m = 'GET', $params = array() ) { $this->m = $m; $this->p = $params; }
	public function get_method() { return $this->m; }
	public function get_param( $k ) { return isset( $this->p[ $k ] ) ? $this->p[ $k ] : null; }
	public function offsetExists( $k ): bool { return isset( $this->p[ $k ] ); }
	#[\ReturnTypeWillChange] public function offsetGet( $k ) { return $this->get_param( $k ); }
	public function offsetSet( $k, $v ): void { $this->p[ $k ] = $v; }
	public function offsetUnset( $k ): void { unset( $this->p[ $k ] ); }
}

/** $wpdb for the enrolment count (enrolment.php counts with one query): published enrolments of a course. */
class Fake_Quiz_WPDB {
	public $posts = 'wp_posts', $postmeta = 'wp_postmeta';
	public function prepare( $q, ...$args ) {
		$args = ( 1 === count( $args ) && is_array( $args[0] ) ) ? $args[0] : $args;
		$i    = 0;
		return preg_replace_callback( '/%[ds]/', function ( $m ) use ( $args, &$i ) { return (string) (int) $args[ $i++ ]; }, $q );
	}
	public function get_var( $q ) {
		preg_match( '/post_parent = (\d+)/', $q, $m );
		return count( array_filter( $GLOBALS['posts'], function ( $p ) use ( $m ) {
			return 'pg_enrolment' === $p->post_type && 'publish' === $p->post_status && isset( $m[1] ) && (int) $p->post_parent === (int) $m[1];
		} ) );
	}
}
$GLOBALS['wpdb'] = new Fake_Quiz_WPDB();

require $theme . '/inc/platform-courses.php';
foreach ( $GLOBALS['hooks']['rest_api_init'] as $cb ) { $cb(); }
$route = function ( $r ) { return $GLOBALS['routes'][ 'prospergenics/v1' . $r ]; };


echo "Sanitising an assignment\n";
$a = prospergenics_courses_sanitize_assignment( array( 'rubric' => array(
	array( 'id' => 'r1', 'text' => ' <b>Works</b> on a phone ' ),
	array( 'id' => 'r1', 'text' => 'Duplicate id' ),
	array( 'text' => '' ),
	'Plain string item',
) ) );
ok( true === $a['required'], 'required by default' );
ok( 3 === count( $a['rubric'] ) && 'Works on a phone' === $a['rubric'][0]['text'], 'empty rows dropped, tags stripped' );
ok( 3 === count( array_unique( array_column( $a['rubric'], 'id' ) ) ), 'duplicate ids replaced, missing ids generated' );
ok( false === prospergenics_courses_sanitize_assignment( array( 'required' => 0, 'rubric' => array( 'x' ) ) )['required'], 'required can be switched off' );
ok( PROSPERGENICS_COURSES_ASSIGNMENT_MAX_RUBRIC === count( prospergenics_courses_sanitize_assignment( array( 'rubric' => array_fill( 0, 30, 'x' ) ) )['rubric'] ), 'at most 10 rubric items' );
ok( prospergenics_courses_sanitize_assignment( json_encode( $a ) ) === $a, 'JSON and array input give the same assignment' );

echo "Links\n";
foreach ( array( 'https://github.com/a/b' => true, 'http://example.test/x?y=1' => true, 'javascript:alert(1)' => false, 'ftp://example.test/x' => false, 'https://user:pw@example.test/' => false, 'not a link' => false, 'https://nodot' => false, '' => false, 'https://example.test/a b' => false ) as $u => $good ) {
	ok( $good === ( '' !== prospergenics_courses_sanitize_submission_url( $u ) ), ( $good ? 'accepts ' : 'rejects ' ) . ( '' === $u ? '(empty)' : $u ) );
}
ok( '' === prospergenics_courses_sanitize_submission_url( 'https://example.test/' . str_repeat( 'a', 600 ) ), 'rejects links over 500 characters' );

echo "Reviews\n";
$asg = prospergenics_courses_sanitize_assignment( array( 'rubric' => array( array( 'id' => 'ra', 'text' => 'Works' ), array( 'id' => 'rb', 'text' => 'Readable' ) ) ) );
$rv  = prospergenics_courses_sanitize_review( $asg, array( 'ra' => array( 'met' => '1', 'comment' => '<i>Nice</i>' ), 'zz' => array( 'met' => 1 ) ), '  Good  ' );
ok( true === $rv['items']['ra']['met'] && 'Nice' === $rv['items']['ra']['comment'] && false === $rv['items']['rb']['met'] && ! isset( $rv['items']['zz'] ), 'met + comment per rubric item; unknown ids dropped; missing = not met' );
ok( '' !== prospergenics_courses_review_problem( 'changes', prospergenics_courses_sanitize_review( $asg, array(), '' ) ), 'changes need written feedback' );
ok( '' === prospergenics_courses_review_problem( 'changes', $rv ) && '' === prospergenics_courses_review_problem( 'approve', prospergenics_courses_sanitize_review( $asg, array(), '' ) ), 'changes with feedback ok; approve needs none' );
ok( '' !== prospergenics_courses_review_problem( 'maybe', $rv ), 'unknown decision refused' );

// Course 10 (instructor 2): module 11, lessons 12 (required project), 13 (plain), 14 (optional project). Learners 5, 6; stranger 7.
foreach ( array( 2 => 'Amina Teacher', 5 => 'Learner Five', 6 => 'Learner Six', 7 => 'Stranger' ) as $id => $name ) {
	$GLOBALS['users'][ $id ] = (object) array( 'ID' => $id, 'display_name' => $name, 'user_email' => "u$id@example.test" );
}
$GLOBALS['caps'][2] = array( 'edit_pg_courses' => true, 'edit_post' => true );
add_post( 10, 'pg_course', 0, 2, 'Web basics' );
add_post( 11, 'pg_module', 10, 2, 'Module 1' );
add_post( 12, 'pg_lesson', 11, 2, 'Build a page' );
add_post( 13, 'pg_lesson', 11, 2, 'Reading' );
add_post( 14, 'pg_lesson', 11, 2, 'Bonus project' );
$saved = prospergenics_courses_save_assignment( 12, array( 'required' => true, 'rubric' => array( array( 'id' => 'ra', 'text' => 'Works' ), array( 'id' => 'rb', 'text' => 'Readable' ) ) ) );
ok( is_string( get_post_meta( 12, '_pg_courses_assignment' ) ) && prospergenics_courses_get_assignment( 12 ) === $saved, 'stored as JSON lesson meta and reads back identical' );
prospergenics_courses_save_assignment( 14, array( 'required' => false, 'rubric' => array( 'Looks good' ) ) );
ok( null === prospergenics_courses_save_assignment( 98, array( 'rubric' => array() ) ) && '' === get_post_meta( 98, '_pg_courses_assignment' ), 'no rubric item removes the assignment' );
ok( null === prospergenics_courses_save_assignment( 12 + 100, null ), 'null removes the assignment' );
ok( prospergenics_courses_lesson_has_assignment( 12 ) && ! prospergenics_courses_lesson_has_assignment( 13 ), 'lesson 12 has an assignment, lesson 13 not' );

echo "Handing in\n";
$GLOBALS['me'] = 5;
$res = prospergenics_courses_submit_assignment( 5, 12, 'https://github.com/five/page', 'My notes' );
ok( $res instanceof WP_Error && 'pg_courses_not_enrolled' === $res->code, 'not enrolled: refused' );
prospergenics_courses_enrol( 5, 10 );
prospergenics_courses_enrol( 6, 10 );
$res = prospergenics_courses_submit_assignment( 5, 13, 'https://github.com/five/page', '' );
ok( $res instanceof WP_Error && 'pg_courses_no_assignment' === $res->code, 'a lesson without an assignment cannot receive a project' );
$res = prospergenics_courses_submit_assignment( 5, 12, 'javascript:alert(1)', '' );
ok( $res instanceof WP_Error && 'pg_courses_bad_link' === $res->code && 400 === $res->data['status'], 'a bad link is refused with 400' );
$res = prospergenics_courses_submit_assignment( 5, 12, 'https://github.com/five/page', "My <b>notes</b>" );
ok( is_array( $res ) && 'submitted' === $res['status'] && 1 === $res['round'] && 'My notes' === $res['notes'] && 10 === $res['course'], 'handed in: status submitted, round 1, notes cleaned, course recorded' );
$first = $res['id'];
$res   = prospergenics_courses_submit_assignment( 5, 12, 'https://example.test/live', 'Changed' );
ok( $res['id'] === $first && 'https://example.test/live' === $res['url'] && 'submitted' === $res['status'], 'handing in again while waiting updates the same record' );
ok( 1 === count( array_filter( $GLOBALS['posts'], function ( $p ) { return 'pg_submission' === $p->post_type && 5 === (int) $p->post_author; } ) ), 'one submission per learner and lesson' );
$opened = prospergenics_courses_opened_map( 5, 10 );
ok( isset( $opened[12] ), 'handing in counts as opening the lesson' );

echo "Required assignment blocks completion and the certificate\n";
prospergenics_courses_touch_lesson( 5, get_post( 13 ) );
prospergenics_courses_touch_lesson( 5, get_post( 14 ) );
$blk = prospergenics_courses_set_lesson_complete( 5, 12, true );
ok( $blk instanceof WP_Error && 'pg_courses_assignment_required' === $blk->code && 403 === $blk->data['status'], '"Mark as complete" refused before approval' );
$complete = $route( '/courses/lessons/(?P<id>\d+)/completion' )[0];
$blk      = call_user_func( $complete['callback'], new WP_REST_Request( 'POST', array( 'id' => 12 ) ) );
ok( $blk instanceof WP_Error && 'pg_courses_assignment_required' === $blk->code, 'POST /courses/lessons/12/completion refused too' );
ok( is_array( prospergenics_courses_set_lesson_complete( 5, 13, true ) ) && is_array( prospergenics_courses_set_lesson_complete( 5, 14, true ) ), 'plain lessons and a non-required assignment complete with the button' );
ok( 66 === prospergenics_courses_progress( 5, 10 ) && null === prospergenics_courses_get_certificate( 5, 10 ), 'progress stops at 66%, no certificate yet' );

echo "Reviewing\n";
$sub = $first;
$r = prospergenics_courses_review_assignment( 5, $sub, 'approve', array(), '' );
ok( $r instanceof WP_Error && 'pg_courses_forbidden' === $r->code, 'a learner cannot review their own project' );
$r = prospergenics_courses_review_assignment( 7, $sub, 'approve', array(), '' );
ok( $r instanceof WP_Error && 'pg_courses_forbidden' === $r->code, 'someone who cannot edit the course cannot review' );
$GLOBALS['caps'][2]['edit_post'] = true;
$r = prospergenics_courses_review_assignment( 2, $sub, 'changes', array(), '' );
ok( $r instanceof WP_Error && 'pg_courses_bad_review' === $r->code, 'requesting changes without feedback is refused' );
$r = prospergenics_courses_review_assignment( 2, $sub, 'changes', array( 'ra' => array( 'met' => 1, 'comment' => 'Great' ), 'rb' => array( 'met' => 0, 'comment' => 'Add comments' ) ), 'Almost there' );
ok( is_array( $r ) && 'changes' === $r['status'] && false === $r['lesson_completed'], 'changes requested: status changes, lesson not complete' );
ok( 1 === count( $GLOBALS['mails'] ) && 'u5@example.test' === $GLOBALS['mails'][0]['to'] && false !== strpos( $GLOBALS['mails'][0]['subject'], 'Changes requested' ), 'the learner is emailed' );
ok( false !== strpos( $GLOBALS['mails'][0]['body'], 'Readable: not met yet (Add comments)' ) && false !== strpos( $GLOBALS['mails'][0]['body'], 'Almost there' ), 'the email carries the rubric result and the summary' );
$r = prospergenics_courses_review_assignment( 2, $sub, 'approve', array(), '' );
ok( $r instanceof WP_Error && 'pg_courses_not_pending' === $r->code && 409 === $r->data['status'], 'a reviewed submission is not reviewable until handed in again' );
$res = prospergenics_courses_submit_assignment( 5, 12, 'https://example.test/live2', 'Fixed' );
ok( 'submitted' === $res['status'] && 2 === $res['round'] && $res['id'] === $sub, 'handing in again after changes: same record, round 2, waiting' );
$r = prospergenics_courses_review_assignment( 2, $sub, 'approve', array( 'ra' => array( 'met' => 1 ), 'rb' => array( 'met' => 1 ) ), 'Well done' );
ok( is_array( $r ) && 'approved' === $r['status'] && true === $r['lesson_completed'], 'approved: lesson completes' );
ok( 100 === prospergenics_courses_progress( 5, 10 ) && null !== prospergenics_courses_get_certificate( 5, 10 ), 'progress 100% and the certificate is issued after approval' );
ok( 2 <= count( $GLOBALS['mails'] ) && false !== strpos( end( $GLOBALS['mails'] )['subject'], 'approved' ), 'the learner is emailed about the approval' );
$res = prospergenics_courses_submit_assignment( 5, 12, 'https://example.test/live3', '' );
ok( $res instanceof WP_Error && 'pg_courses_already_approved' === $res->code, 'approved work is final' );

echo "A non-required assignment does not hold up the certificate\n";
$GLOBALS['me'] = 6;
foreach ( array( 13, 14 ) as $l ) { prospergenics_courses_touch_lesson( 6, get_post( $l ) ); prospergenics_courses_set_lesson_complete( 6, $l, true ); }
prospergenics_courses_touch_lesson( 6, get_post( 12 ) );
ok( 66 === prospergenics_courses_progress( 6, 10 ), 'learner 6 without a project: 66%' );
prospergenics_courses_save_assignment( 12, array( 'required' => false, 'rubric' => array( 'Works' ) ) );
$done = prospergenics_courses_set_lesson_complete( 6, 12, true );
ok( is_array( $done ) && 100 === $done['progress'], 'switching "required" off lets the lesson complete without review' );
prospergenics_courses_save_assignment( 12, $saved );

echo "Review queue, pages and REST\n";
$GLOBALS['me'] = 6;
prospergenics_courses_set_lesson_complete( 6, 12, false );
$res = prospergenics_courses_submit_assignment( 6, 12, 'https://example.test/six', 'Six notes' );
$q   = prospergenics_courses_review_queue( array( get_post( 10 ) ) );
ok( 1 === count( $q['pending'] ) && $q['pending'][0]->ID === $res['id'] && 1 === count( $q['reviewed'] ), 'queue: one waiting, one reviewed' );
ok( array() === prospergenics_courses_review_queue( array() )['pending'], 'no courses: empty queue' );
$GLOBALS['me'] = 2;
$qh = prospergenics_courses_review_queue_html( array( get_post( 10 ) ) );
ok( false !== strpos( $qh, 'Learner Six' ) && false !== strpos( $qh, 'name="decision" value="approve"' ) && false !== strpos( $qh, 'name="decision" value="changes"' ) && false !== strpos( $qh, 'name="rubric[ra][met]"' ), 'the dashboard shows the project with per-rubric inputs and both decisions' );
ok( false !== strpos( $qh, 'rel="nofollow noopener noreferrer ugc"' ) && false !== strpos( $qh, 'nonce-pg_courses_review_' . $res['id'] ), 'learner links are nofollow and the form has a nonce' );
ok( '' === prospergenics_courses_review_queue_html( array( get_post( 11 ) ) ), 'no assignment in the courses: no queue block' );
$route_review = $route( '/courses/submissions/(?P<id>\d+)/review' );
ok( 'prospergenics_courses_rest_instructor' === $route_review['permission_callback'], 'the review route needs the instructor capability' );
$rr = call_user_func( $route_review['callback'], new WP_REST_Request( 'POST', array( 'id' => $res['id'], 'decision' => 'approve', 'items' => array( 'ra' => array( 'met' => 1 ) ), 'summary' => 'ok' ) ) );
ok( is_array( $rr ) && 'approved' === $rr['status'], 'POST /courses/submissions/{id}/review approves' );
$GLOBALS['me'] = 6;
$html = prospergenics_courses_assignment_html( get_post( 12 ), 6, true );
ok( false !== strpos( $html, 'Approved' ) && false !== strpos( $html, 'Mentor feedback' ) && false === strpos( $html, 'name="project_url"' ), 'learner page: approved status and feedback, no form any more' );
$GLOBALS['me'] = 5;
ok( '' === prospergenics_courses_assignment_html( get_post( 13 ), 5, true ), 'no project section on a lesson without an assignment' );
$ed = prospergenics_courses_assignment_html( get_post( 12 ), 2, false );
ok( false !== strpos( $ed, 'previewing' ) && false === strpos( $ed, 'name="project_url"' ) && false !== strpos( $ed, 'Readable' ), 'editor preview: rubric, no form' );
$get = $route( '/courses/lessons/(?P<id>\d+)/assignment' );
ok( 'prospergenics_courses_rest_logged_in' === $get[0]['permission_callback'] && 'prospergenics_courses_rest_logged_in' === $get[1]['permission_callback'], 'the learner routes need login' );
$GLOBALS['me'] = 5;
$g = call_user_func( $get[0]['callback'], new WP_REST_Request( 'GET', array( 'id' => 12 ) ) );
ok( is_array( $g ) && 'approved' === $g['submission']['status'] && isset( $g['assignment']['rubric'] ), 'GET returns the rubric and the learner\'s own submission' );

echo "Rate limit\n";
$GLOBALS['transients'] = array();
$limited = false;
$GLOBALS['me'] = 6;
prospergenics_courses_save_assignment( 14, array( 'required' => false, 'rubric' => array( 'x' ) ) );
for ( $i = 0; $i < 15; $i++ ) {
	$x = prospergenics_courses_submit_assignment( 6, 14, 'https://example.test/' . $i, '' );
	if ( $x instanceof WP_Error && 'pg_courses_rate_limited' === $x->code ) { $limited = true; break; }
}
ok( $limited, 'too many hand-ins in a minute: 429 pg_courses_rate_limited' );

echo "Clean-up\n";
$before = count( array_filter( $GLOBALS['posts'], function ( $p ) { return 'pg_submission' === $p->post_type; } ) );
ok( $before >= 2, 'there are submissions to clean up (' . $before . ')' );
foreach ( $GLOBALS['hooks']['before_delete_post'] as $cb ) { $cb( 12 ); }
ok( 0 === count( array_filter( $GLOBALS['posts'], function ( $p ) { return 'pg_submission' === $p->post_type && 12 === (int) $p->post_parent; } ) ), 'deleting a lesson deletes its submissions' );
prospergenics_courses_submit_assignment( 6, 14, 'https://example.test/again', '' );
$GLOBALS['transients'] = array();
prospergenics_courses_submit_assignment( 6, 14, 'https://example.test/again2', '' );
ok( 1 <= prospergenics_courses_delete_submissions( array( 'author' => 6 ) ) && null === prospergenics_courses_get_submission( 6, 14 ), 'deleting a user\'s data removes their submissions' );
foreach ( $GLOBALS['hooks']['wp_privacy_personal_data_exporters'] as $cb ) { $ex = $cb( array() ); }
ok( isset( $ex['prospergenics-course-projects'] ), 'the privacy exporter lists projects' );
foreach ( $GLOBALS['hooks']['wp_privacy_personal_data_erasers'] as $cb ) { $er = $cb( array() ); }
ok( isset( $er['prospergenics-course-projects'] ), 'the privacy eraser lists projects' );

echo $failures ? "\n$failures FAILED\n" : "\nAll assignment tests passed.\n";
exit( $failures ? 1 : 0 );

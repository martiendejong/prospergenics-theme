<?php
/**
 * Courses track: project assignments with mentor review (card #6463).
 *
 * Certificates used to prove only that lessons were clicked through. An assignment is a lesson
 * where the learner hands in a project (a link, such as a GitHub repository or a live URL, and
 * notes) and a mentor reviews it against a rubric.
 *
 * Storage
 *   - The assignment: lesson meta _pg_courses_assignment, JSON {required, rubric: [{id, text}]},
 *     sanitised on every save (prospergenics_courses_sanitize_assignment()). The lesson text is the
 *     brief. A lesson without a rubric item is not an assignment yet (kept as a draft for the
 *     instructor, never shown to learners).
 *   - Submissions: the internal post type pg_submission, ONE per learner and lesson, so a learner
 *     who hands in again after "changes requested" updates the same record (post_author =
 *     learner, post_parent = lesson). Meta: _pg_courses_sub_course, _url, _notes, _status
 *     (submitted | changes | approved), _round (how many times it was handed in),
 *     _submitted_at, _review (JSON {items: {rubric id: {met, comment}}, summary, reviewer, at}).
 *     Why a post type and not meta on the enrolment like quiz attempts: the mentor queue must
 *     list submissions across all learners and courses, filtered by status, which is a plain
 *     WP_Query on a post type. Unenrolling does not delete a submission (the mentor's feedback is
 *     not the learner's progress); deleting the lesson, the course or the user does, and the
 *     privacy exporter and eraser include them.
 *
 * Completion: a lesson whose assignment is "required" completes only when the submission is
 * approved (prospergenics_courses_assignment_completion_block(), called by
 * prospergenics_courses_set_lesson_complete(), exactly like the quiz). Progress reaches 100%, and
 * so the certificate is issued, only after every required assignment of the course is approved.
 * An assignment that is not required completes with "Mark as complete" as before; the learner
 * can still hand in the project.
 *
 * Who reviews: anyone who may edit the course (its instructor, editors, administrators), never
 * their own submission. The review queue is on the instructor dashboard.
 *
 * Entry points (act on the current user, check a nonce or REST nonce, rate limited):
 *   POST admin-post.php?action=pg_courses_submit   the lesson page form (works without JavaScript)
 *   POST admin-post.php?action=pg_courses_review   the dashboard review form
 *   GET|POST /prospergenics/v1/courses/lessons/{id}/assignment   own submission / hand in
 *   POST /prospergenics/v1/courses/submissions/{id}/review        {decision, items, summary}
 *
 * Emails: the learner is emailed when the submission is reviewed (prospergenics_courses_assignment_reviewed).
 */

defined( 'ABSPATH' ) || exit;

const PROSPERGENICS_COURSES_ASSIGNMENT_MAX_RUBRIC = 10;
/** Hand-ins and reviews a user may send per minute. */
const PROSPERGENICS_COURSES_ASSIGNMENT_RATE_LIMIT = 10;

/* ------------------------------------------------------------------ pure helpers */

/** The review states of a submission, slug => label. */
function prospergenics_courses_submission_statuses() {
	return array(
		'submitted' => 'Waiting for review',
		'changes'   => 'Changes requested',
		'approved'  => 'Approved',
	);
}

/** Plain text, cut to $max characters (multiline keeps line breaks). */
function prospergenics_courses_assignment_text( $text, $max, $multiline = false ) {
	return prospergenics_courses_quiz_text( $text, $max, $multiline );
}

/**
 * Sanitise an assignment (array or JSON).
 *
 * @return array{required:bool,rubric:array<int,array{id:string,text:string}>}
 */
function prospergenics_courses_sanitize_assignment( $raw ) {
	if ( is_string( $raw ) ) {
		$raw = json_decode( $raw, true );
	}
	$raw = is_array( $raw ) ? $raw : array();
	$out = array( 'required' => ! array_key_exists( 'required', $raw ) || ! empty( $raw['required'] ), 'rubric' => array() );
	$ids = array();
	foreach ( isset( $raw['rubric'] ) && is_array( $raw['rubric'] ) ? array_values( $raw['rubric'] ) : array() as $i => $item ) {
		if ( count( $out['rubric'] ) >= PROSPERGENICS_COURSES_ASSIGNMENT_MAX_RUBRIC ) {
			break;
		}
		$text = prospergenics_courses_assignment_text( is_array( $item ) ? ( isset( $item['text'] ) ? $item['text'] : '' ) : ( is_scalar( $item ) ? $item : '' ), 300 );
		if ( '' === $text ) {
			continue; // an empty rubric row is just dropped
		}
		$id = is_array( $item ) && isset( $item['id'] ) ? substr( strtolower( preg_replace( '/[^A-Za-z0-9]/', '', (string) $item['id'] ) ), 0, 24 ) : '';
		if ( '' === $id || isset( $ids[ $id ] ) ) {
			$id = 'r' . substr( md5( $i . '|' . $text . '|' . count( $ids ) ), 0, 10 );
		}
		$ids[ $id ]        = true;
		$out['rubric'][]   = array( 'id' => $id, 'text' => $text );
	}
	return $out;
}

/**
 * A link a learner hands in: http(s) only, no credentials in it, at most 500 characters.
 *
 * @return string The cleaned URL, or '' when it is not acceptable.
 */
function prospergenics_courses_sanitize_submission_url( $url ) {
	$url = trim( (string) $url );
	if ( '' === $url || strlen( $url ) > 500 || preg_match( '/[\s<>"\x00-\x1F\x7F]/', $url ) ) {
		return '';
	}
	$parts = wp_parse_url( $url );
	if ( ! is_array( $parts ) || empty( $parts['host'] ) || ! isset( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) || isset( $parts['user'] ) || isset( $parts['pass'] ) ) {
		return '';
	}
	if ( false === strpos( $parts['host'], '.' ) && 'localhost' !== strtolower( $parts['host'] ) ) {
		return '';
	}
	return esc_url_raw( $url, array( 'http', 'https' ) );
}

/**
 * Sanitise a review: per rubric item met + comment, an overall summary, and the decision.
 * Items for rubric ids that do not exist are dropped; missing ones count as "not met".
 *
 * @return array{items:array,summary:string}
 */
function prospergenics_courses_sanitize_review( array $assignment, $items, $summary ) {
	$items = is_array( $items ) ? $items : array();
	$out   = array();
	foreach ( $assignment['rubric'] as $r ) {
		$in            = isset( $items[ $r['id'] ] ) && is_array( $items[ $r['id'] ] ) ? $items[ $r['id'] ] : array();
		$out[ $r['id'] ] = array(
			'met'     => ! empty( $in['met'] ) && 'false' !== $in['met'] && '0' !== $in['met'],
			'comment' => prospergenics_courses_assignment_text( isset( $in['comment'] ) ? $in['comment'] : '', 1200, true ),
		);
	}
	return array( 'items' => $out, 'summary' => prospergenics_courses_assignment_text( $summary, 3000, true ) );
}

/** Whether a review is acceptable for the decision: changes need written feedback of some kind. */
function prospergenics_courses_review_problem( $decision, array $review ) {
	if ( ! in_array( $decision, array( 'approve', 'changes' ), true ) ) {
		return 'Choose approve or request changes.';
	}
	if ( 'changes' === $decision ) {
		$has = '' !== $review['summary'];
		foreach ( $review['items'] as $item ) {
			$has = $has || '' !== $item['comment'];
		}
		if ( ! $has ) {
			return 'Say what should change: write a summary or a comment on a rubric item.';
		}
	}
	return '';
}

/* ------------------------------------------------------------------ the assignment (lesson meta) */

/** A lesson's assignment, or null. Without drafts: only when it has a rubric item. */
function prospergenics_courses_get_assignment( $lesson_id, $include_drafts = false ) {
	$raw = get_post_meta( (int) $lesson_id, '_pg_courses_assignment', true );
	if ( '' === $raw || null === $raw || false === $raw ) {
		return null;
	}
	$a = prospergenics_courses_sanitize_assignment( $raw );
	if ( ! $a['rubric'] && ! $include_drafts ) {
		return null;
	}
	return $a;
}

function prospergenics_courses_lesson_has_assignment( $lesson_id ) {
	return null !== prospergenics_courses_get_assignment( $lesson_id );
}

/** Save (or, with null / no rubric, remove) a lesson's assignment. Callers check edit_post. */
function prospergenics_courses_save_assignment( $lesson_id, $raw ) {
	if ( null === $raw || '' === $raw || array() === $raw ) {
		delete_post_meta( (int) $lesson_id, '_pg_courses_assignment' );
		return null;
	}
	$a = prospergenics_courses_sanitize_assignment( $raw );
	if ( ! $a['rubric'] ) {
		delete_post_meta( (int) $lesson_id, '_pg_courses_assignment' );
		return null;
	}
	update_post_meta( (int) $lesson_id, '_pg_courses_assignment', wp_slash( wp_json_encode( $a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
	return $a;
}

/* ------------------------------------------------------------------ submissions */

add_action( 'init', function () {
	register_post_type( 'pg_submission', array(
		'labels'              => array( 'name' => 'Project submissions', 'singular_name' => 'Project submission' ),
		'public'              => false,
		'show_ui'             => false,
		'publicly_queryable'  => false,
		'exclude_from_search' => true,
		'rewrite'             => false,
		'query_var'           => false,
		'supports'            => array( 'title', 'author' ),
		'show_in_rest'        => false,
	) );
	// The assignment is edited through the wizard (REST route of rest.php) or the lesson editor;
	// the rubric is not secret, but there is nothing to gain from wp/v2 exposing it.
	register_post_meta( 'pg_lesson', '_pg_courses_assignment', array(
		'type'              => 'string',
		'single'            => true,
		'show_in_rest'      => false,
		'sanitize_callback' => function ( $value ) {
			return wp_json_encode( prospergenics_courses_sanitize_assignment( $value ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		},
		'auth_callback'     => function ( $allowed, $meta_key, $post_id ) {
			return current_user_can( 'edit_post', $post_id );
		},
	) );
}, 6 );

/** The learner's submission for a lesson, or null. */
function prospergenics_courses_get_submission( $user_id, $lesson_id ) {
	if ( ! $user_id || ! $lesson_id ) {
		return null;
	}
	$posts = get_posts( array(
		'post_type'        => 'pg_submission',
		'post_status'      => 'publish',
		'author'           => (int) $user_id,
		'post_parent'      => (int) $lesson_id,
		'posts_per_page'   => 1,
		'suppress_filters' => true,
		'no_found_rows'    => true,
	) );
	return $posts ? $posts[0] : null;
}

/** A submission as a plain array (what the learner page, the queue and REST show). */
function prospergenics_courses_submission_data( $post ) {
	$review = json_decode( (string) get_post_meta( $post->ID, '_pg_courses_sub_review', true ), true );
	return array(
		'id'           => (int) $post->ID,
		'lesson'       => (int) $post->post_parent,
		'course'       => (int) get_post_meta( $post->ID, '_pg_courses_sub_course', true ),
		'learner'      => (int) $post->post_author,
		'url'          => (string) get_post_meta( $post->ID, '_pg_courses_sub_url', true ),
		'notes'        => (string) get_post_meta( $post->ID, '_pg_courses_sub_notes', true ),
		'status'       => (string) get_post_meta( $post->ID, '_pg_courses_sub_status', true ),
		'round'        => max( 1, (int) get_post_meta( $post->ID, '_pg_courses_sub_round', true ) ),
		'submitted_at' => (int) get_post_meta( $post->ID, '_pg_courses_sub_submitted_at', true ),
		'review'       => is_array( $review ) ? $review : null,
	);
}

function prospergenics_courses_assignment_approved( $user_id, $lesson_id ) {
	$sub = prospergenics_courses_get_submission( $user_id, $lesson_id );
	return $sub && 'approved' === get_post_meta( $sub->ID, '_pg_courses_sub_status', true );
}

/**
 * Why "Mark as complete" is refused for this lesson (WP_Error), or null. Called by
 * prospergenics_courses_set_lesson_complete().
 */
function prospergenics_courses_assignment_completion_block( $user_id, $lesson_id ) {
	$a = prospergenics_courses_get_assignment( $lesson_id );
	if ( $a && $a['required'] && ! prospergenics_courses_assignment_approved( $user_id, $lesson_id ) ) {
		return new WP_Error( 'pg_courses_assignment_required', 'Hand in the project and have it approved to complete this lesson.', array( 'status' => 403 ) );
	}
	return null;
}

function prospergenics_courses_assignment_rate_ok( $user_id ) {
	$key  = 'pg_courses_assign_rl_' . (int) $user_id;
	$rate = prospergenics_courses_rate_hit( get_transient( $key ), time(), PROSPERGENICS_COURSES_ASSIGNMENT_RATE_LIMIT );
	set_transient( $key, $rate['state'], PROSPERGENICS_COURSES_RATE_WINDOW );
	return $rate['allowed'];
}

/**
 * The current learner hands in (or hands in again) their project.
 *
 * @return array|WP_Error The submission data.
 */
function prospergenics_courses_submit_assignment( $user_id, $lesson_id, $url, $notes ) {
	$lesson    = get_post( $lesson_id );
	$course_id = $lesson ? prospergenics_courses_course_of( $lesson ) : 0;
	if ( ! $lesson || 'pg_lesson' !== $lesson->post_type || 'publish' !== $lesson->post_status || ! $course_id ) {
		return new WP_Error( 'pg_courses_not_found', 'Lesson not found.', array( 'status' => 404 ) );
	}
	if ( ! prospergenics_courses_get_enrolment( $user_id, $course_id ) || ! prospergenics_courses_can_view_lesson( $lesson, $user_id ) ) {
		return new WP_Error( 'pg_courses_not_enrolled', 'Enrol in the course first.', array( 'status' => 403 ) );
	}
	if ( ! prospergenics_courses_lesson_has_assignment( $lesson->ID ) ) {
		return new WP_Error( 'pg_courses_no_assignment', 'This lesson has no assignment.', array( 'status' => 404 ) );
	}
	$link = prospergenics_courses_sanitize_submission_url( $url );
	if ( '' === $link ) {
		return new WP_Error( 'pg_courses_bad_link', 'Add a link that starts with https:// (for example your GitHub repository or the live site).', array( 'status' => 400 ) );
	}
	$existing = prospergenics_courses_get_submission( $user_id, $lesson->ID );
	if ( $existing && 'approved' === get_post_meta( $existing->ID, '_pg_courses_sub_status', true ) ) {
		return new WP_Error( 'pg_courses_already_approved', 'This project is already approved.', array( 'status' => 409 ) );
	}
	if ( ! prospergenics_courses_assignment_rate_ok( $user_id ) ) {
		return new WP_Error( 'pg_courses_rate_limited', 'Too many attempts. Try again in a minute.', array( 'status' => 429 ) );
	}
	if ( $existing ) {
		$id = $existing->ID;
	} else {
		$id = wp_insert_post( array(
			'post_type'   => 'pg_submission',
			'post_status' => 'publish',
			'post_author' => (int) $user_id,
			'post_parent' => (int) $lesson->ID,
			'post_title'  => 'Submission ' . (int) $user_id . '/' . (int) $lesson->ID,
		), true );
		if ( is_wp_error( $id ) ) {
			return new WP_Error( 'pg_courses_save_failed', 'Could not save your project. Please try again.', array( 'status' => 500 ) );
		}
	}
	update_post_meta( $id, '_pg_courses_sub_course', (int) $course_id );
	update_post_meta( $id, '_pg_courses_sub_url', wp_slash( $link ) );
	update_post_meta( $id, '_pg_courses_sub_notes', wp_slash( prospergenics_courses_assignment_text( $notes, 3000, true ) ) );
	// The round counts hand-ins a mentor sees: editing the link while it still waits is not a new one.
	$round = $existing ? max( 1, (int) get_post_meta( $id, '_pg_courses_sub_round', true ) ) + ( 'changes' === get_post_meta( $id, '_pg_courses_sub_status', true ) ? 1 : 0 ) : 1;
	update_post_meta( $id, '_pg_courses_sub_round', $round );
	update_post_meta( $id, '_pg_courses_sub_status', 'submitted' );
	update_post_meta( $id, '_pg_courses_sub_submitted_at', time() );
	prospergenics_courses_touch_lesson( $user_id, $lesson ); // handing in means it was opened
	do_action( 'prospergenics_courses_assignment_submitted', (int) $user_id, (int) $lesson->ID, (int) $id );
	return prospergenics_courses_submission_data( get_post( $id ) );
}

/** Whether the user may review submissions of the course (and is not the learner). */
function prospergenics_courses_can_review( $user_id, $submission ) {
	$course_id = (int) get_post_meta( $submission->ID, '_pg_courses_sub_course', true );
	return $user_id && (int) $submission->post_author !== (int) $user_id && $course_id && user_can( $user_id, 'edit_post', $course_id );
}

/**
 * A mentor reviews a submission: feedback per rubric item, a summary and a decision.
 *
 * @param string $decision 'approve' or 'changes'
 * @return array|WP_Error The submission data (with 'lesson_completed' and 'certificate' after an approval).
 */
function prospergenics_courses_review_assignment( $reviewer_id, $submission_id, $decision, $items, $summary ) {
	$sub = get_post( $submission_id );
	if ( ! $sub || 'pg_submission' !== $sub->post_type ) {
		return new WP_Error( 'pg_courses_not_found', 'Submission not found.', array( 'status' => 404 ) );
	}
	if ( ! prospergenics_courses_can_review( $reviewer_id, $sub ) ) {
		return new WP_Error( 'pg_courses_forbidden', 'You cannot review this submission.', array( 'status' => 403 ) );
	}
	if ( 'submitted' !== get_post_meta( $sub->ID, '_pg_courses_sub_status', true ) ) {
		return new WP_Error( 'pg_courses_not_pending', 'This submission is not waiting for a review (it may already be reviewed).', array( 'status' => 409 ) );
	}
	$lesson = get_post( $sub->post_parent );
	$a      = $lesson ? prospergenics_courses_get_assignment( $lesson->ID, true ) : null;
	if ( ! $a ) {
		return new WP_Error( 'pg_courses_no_assignment', 'This lesson has no assignment any more.', array( 'status' => 404 ) );
	}
	$review  = prospergenics_courses_sanitize_review( $a, $items, $summary );
	$problem = prospergenics_courses_review_problem( $decision, $review );
	if ( '' !== $problem ) {
		return new WP_Error( 'pg_courses_bad_review', $problem, array( 'status' => 400 ) );
	}
	if ( ! prospergenics_courses_assignment_rate_ok( $reviewer_id ) ) {
		return new WP_Error( 'pg_courses_rate_limited', 'Too many reviews in a short time. Wait a minute.', array( 'status' => 429 ) );
	}
	$review['reviewer'] = (int) $reviewer_id;
	$review['at']       = time();
	update_post_meta( $sub->ID, '_pg_courses_sub_review', wp_slash( wp_json_encode( $review, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
	update_post_meta( $sub->ID, '_pg_courses_sub_status', 'approve' === $decision ? 'approved' : 'changes' );

	$out = prospergenics_courses_submission_data( get_post( $sub->ID ) ) + array( 'lesson_completed' => false, 'certificate' => null );
	if ( 'approve' === $decision ) {
		$done = prospergenics_courses_set_lesson_complete( (int) $sub->post_author, $lesson->ID, true );
		if ( is_array( $done ) ) {
			$out['lesson_completed'] = true;
			$out['certificate']      = $done['certificate'];
		}
	}
	do_action( 'prospergenics_courses_assignment_reviewed', (int) $sub->post_author, (int) $lesson->ID, (int) $sub->ID, 'approve' === $decision ? 'approved' : 'changes' );
	return $out;
}

/**
 * The review queue for a list of courses: submissions waiting for review, oldest first, then
 * the latest reviewed ones.
 *
 * @param WP_Post[] $courses
 * @return array{pending:WP_Post[],reviewed:WP_Post[]}
 */
function prospergenics_courses_review_queue( array $courses, $reviewed_limit = 10 ) {
	$ids = array_values( array_filter( array_map( function ( $c ) { return (int) $c->ID; }, $courses ) ) );
	if ( ! $ids ) {
		return array( 'pending' => array(), 'reviewed' => array() );
	}
	$base    = array(
		'post_type'        => 'pg_submission',
		'post_status'      => 'publish',
		'suppress_filters' => true,
		'no_found_rows'    => true,
		'meta_key'         => '_pg_courses_sub_submitted_at',
		'orderby'          => 'meta_value_num',
	);
	$course  = array( 'key' => '_pg_courses_sub_course', 'value' => $ids, 'compare' => 'IN' );
	$pending = get_posts( $base + array( 'posts_per_page' => 100, 'order' => 'ASC', 'meta_query' => array( $course, array( 'key' => '_pg_courses_sub_status', 'value' => 'submitted' ) ) ) );
	$done    = get_posts( $base + array( 'posts_per_page' => (int) $reviewed_limit, 'order' => 'DESC', 'meta_query' => array( $course, array( 'key' => '_pg_courses_sub_status', 'value' => array( 'approved', 'changes' ), 'compare' => 'IN' ) ) ) );
	return array( 'pending' => $pending, 'reviewed' => $done );
}

/* ------------------------------------------------------------------ cleanup */

/** Delete submissions by lesson, course or learner. */
function prospergenics_courses_delete_submissions( array $args ) {
	$posts = get_posts( $args + array( 'post_type' => 'pg_submission', 'post_status' => 'any', 'posts_per_page' => -1, 'fields' => 'ids', 'suppress_filters' => true, 'no_found_rows' => true ) );
	$n     = 0;
	foreach ( $posts as $id ) {
		if ( wp_delete_post( $id, true ) ) {
			$n++;
		}
	}
	return $n;
}

add_action( 'before_delete_post', function ( $post_id ) {
	$type = get_post_type( $post_id );
	if ( 'pg_lesson' === $type ) {
		prospergenics_courses_delete_submissions( array( 'post_parent' => (int) $post_id ) );
	} elseif ( 'pg_course' === $type ) {
		prospergenics_courses_delete_submissions( array( 'meta_key' => '_pg_courses_sub_course', 'meta_value' => (int) $post_id ) );
	}
}, 9 );

/* ------------------------------------------------------------------ REST and forms */

add_action( 'rest_api_init', function () {
	$id_arg = array( 'validate_callback' => function ( $v ) { return is_numeric( $v ) && $v > 0; } );
	register_rest_route( PROSPERGENICS_COURSES_NS, '/courses/lessons/(?P<id>\d+)/assignment', array(
		array(
			'methods'             => 'GET',
			'callback'            => function ( WP_REST_Request $request ) {
				$lesson = get_post( (int) $request['id'] );
				if ( ! $lesson || 'pg_lesson' !== $lesson->post_type || ! prospergenics_courses_can_view_lesson( $lesson ) || ! prospergenics_courses_lesson_has_assignment( $lesson->ID ) ) {
					return new WP_Error( 'pg_courses_not_found', 'Assignment not found.', array( 'status' => 404 ) );
				}
				$sub = prospergenics_courses_get_submission( get_current_user_id(), $lesson->ID );
				return array( 'assignment' => prospergenics_courses_get_assignment( $lesson->ID ), 'submission' => $sub ? prospergenics_courses_submission_data( $sub ) : null );
			},
			'permission_callback' => 'prospergenics_courses_rest_logged_in',
			'args'                => array( 'id' => $id_arg ),
		),
		array(
			'methods'             => 'POST',
			'callback'            => function ( WP_REST_Request $request ) {
				return prospergenics_courses_submit_assignment( get_current_user_id(), (int) $request['id'], (string) $request['url'], (string) $request['notes'] );
			},
			'permission_callback' => 'prospergenics_courses_rest_logged_in',
			'args'                => array(
				'id'    => $id_arg,
				'url'   => array( 'type' => 'string', 'required' => true ),
				'notes' => array( 'type' => 'string' ),
			),
		),
	) );
	register_rest_route( PROSPERGENICS_COURSES_NS, '/courses/submissions/(?P<id>\d+)/review', array(
		'methods'             => 'POST',
		'callback'            => function ( WP_REST_Request $request ) {
			return prospergenics_courses_review_assignment( get_current_user_id(), (int) $request['id'], (string) $request['decision'], $request['items'], (string) $request['summary'] );
		},
		'permission_callback' => 'prospergenics_courses_rest_instructor',
		'args'                => array(
			'id'       => $id_arg,
			'decision' => array( 'type' => 'string', 'required' => true ),
			'items'    => array( 'type' => 'object' ),
			'summary'  => array( 'type' => 'string' ),
		),
	) );
} );

// The lesson page form (no JavaScript needed).
add_action( 'admin_post_pg_courses_submit', function () {
	$lesson_id = isset( $_POST['lesson_id'] ) ? absint( $_POST['lesson_id'] ) : 0;
	check_admin_referer( 'pg_courses_submit_' . $lesson_id );
	$url    = 'pg_lesson' === get_post_type( $lesson_id ) ? get_permalink( $lesson_id ) : home_url( '/courses/' );
	$result = prospergenics_courses_submit_assignment(
		get_current_user_id(),
		$lesson_id,
		isset( $_POST['project_url'] ) ? sanitize_text_field( wp_unslash( $_POST['project_url'] ) ) : '',
		isset( $_POST['project_notes'] ) ? sanitize_textarea_field( wp_unslash( $_POST['project_notes'] ) ) : ''
	);
	if ( is_wp_error( $result ) ) {
		$map = array( 'pg_courses_bad_link' => 'project_bad_link', 'pg_courses_rate_limited' => 'quiz_rate', 'pg_courses_already_approved' => 'project_approved' );
		prospergenics_courses_redirect( $url . '#pgc-project', isset( $map[ $result->get_error_code() ] ) ? $map[ $result->get_error_code() ] : 'error' );
	}
	wp_safe_redirect( add_query_arg( 'pgc', 'project_submitted', $url ) . '#pgc-project' );
	exit;
} );

add_action( 'admin_post_nopriv_pg_courses_submit', function () {
	$id = isset( $_POST['lesson_id'] ) ? absint( $_POST['lesson_id'] ) : 0;
	wp_safe_redirect( wp_login_url( $id ? get_permalink( $id ) : home_url( '/courses/' ) ) );
	exit;
} );

// The dashboard review form.
add_action( 'admin_post_pg_courses_review', function () {
	$sub_id = isset( $_POST['submission_id'] ) ? absint( $_POST['submission_id'] ) : 0;
	check_admin_referer( 'pg_courses_review_' . $sub_id );
	$back = home_url( '/instructor/dashboard/' ) . '#pgc-reviews';
	if ( ! is_user_logged_in() || ! current_user_can( 'edit_pg_courses' ) ) {
		prospergenics_courses_redirect( $back, 'error' );
	}
	$decision = isset( $_POST['decision'] ) ? sanitize_key( wp_unslash( $_POST['decision'] ) ) : '';
	$items    = array();
	// phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- every value is sanitised in prospergenics_courses_sanitize_review()
	$posted = isset( $_POST['rubric'] ) && is_array( $_POST['rubric'] ) ? wp_unslash( $_POST['rubric'] ) : array();
	foreach ( $posted as $rid => $row ) {
		$rid = substr( preg_replace( '/[^a-z0-9]/', '', strtolower( (string) $rid ) ), 0, 24 );
		if ( '' !== $rid && is_array( $row ) ) {
			$items[ $rid ] = array( 'met' => ! empty( $row['met'] ), 'comment' => isset( $row['comment'] ) ? (string) $row['comment'] : '' );
		}
	}
	$result = prospergenics_courses_review_assignment( get_current_user_id(), $sub_id, $decision, $items, isset( $_POST['summary'] ) ? wp_unslash( $_POST['summary'] ) : '' );
	if ( is_wp_error( $result ) ) {
		$map = array( 'pg_courses_bad_review' => 'review_incomplete', 'pg_courses_rate_limited' => 'quiz_rate', 'pg_courses_not_pending' => 'review_done' );
		prospergenics_courses_redirect( $back, isset( $map[ $result->get_error_code() ] ) ? $map[ $result->get_error_code() ] : 'error' );
	}
	prospergenics_courses_redirect( $back, 'approved' === $result['status'] ? 'review_approved' : 'review_changes' );
} );

add_action( 'admin_post_nopriv_pg_courses_review', function () {
	wp_safe_redirect( wp_login_url( home_url( '/instructor/dashboard/' ) ) );
	exit;
} );

/* ------------------------------------------------------------------ email */

function prospergenics_courses_mail_review( $user_id, $lesson_id, $sub_id, $result ) {
	$user   = get_userdata( (int) $user_id );
	$lesson = get_post( (int) $lesson_id );
	$sub    = get_post( (int) $sub_id );
	if ( ! $user || ! $lesson || ! $sub ) {
		return;
	}
	$title   = wp_strip_all_tags( get_the_title( $lesson ) );
	$data    = prospergenics_courses_submission_data( $sub );
	$review  = $data['review'];
	$summary = $review && '' !== $review['summary'] ? "\nFeedback from your mentor:\n" . $review['summary'] . "\n" : '';
	$rubric  = '';
	$a       = prospergenics_courses_get_assignment( $lesson->ID, true );
	if ( $a && $review ) {
		foreach ( $a['rubric'] as $r ) {
			$item    = isset( $review['items'][ $r['id'] ] ) ? $review['items'][ $r['id'] ] : array( 'met' => false, 'comment' => '' );
			$rubric .= sprintf( "- %s: %s%s\n", $r['text'], $item['met'] ? 'met' : 'not met yet', '' !== $item['comment'] ? ' (' . $item['comment'] . ')' : '' );
		}
	}
	if ( 'approved' === $result ) {
		$subject = sprintf( 'Your project was approved: %s', $title );
		$lead    = sprintf( "Good news: your project for \"%s\" was approved and the lesson is complete.", $title );
		$next    = 'See your progress: ' . get_permalink( $lesson ) . "\n";
	} else {
		$subject = sprintf( 'Changes requested on your project: %s', $title );
		$lead    = sprintf( "A mentor reviewed your project for \"%s\" and asked for some changes. You can update your link or notes and hand it in again.", $title );
		$next    = 'Hand it in again: ' . get_permalink( $lesson ) . "#pgc-project\n";
	}
	$body = sprintf( "Hi %s,\n\n%s\n%s%s\n%s", $user->display_name, $lead, '' !== $rubric ? "\nRubric:\n" . $rubric : '', $summary, $next );
	prospergenics_profiles_send_mail( $user->user_email, $subject, $body, 'course_project_review', $user->ID );
}
add_action( 'prospergenics_courses_assignment_reviewed', 'prospergenics_courses_mail_review', 10, 4 );

/* ------------------------------------------------------------------ learner page */

/** Label + CSS modifier for a status. */
function prospergenics_courses_submission_badge( $status ) {
	$labels = prospergenics_courses_submission_statuses();
	return '<span class="pgc-sub-status pgc-sub-status--' . esc_attr( $status ) . '">' . esc_html( isset( $labels[ $status ] ) ? $labels[ $status ] : $status ) . '</span>';
}

/** The rubric of a review as a list: met or not, with the mentor's comment. */
function prospergenics_courses_review_html( array $a, array $data ) {
	$review = $data['review'];
	if ( ! $review ) {
		return '';
	}
	$html = '<div class="pgc-sub-review"><h3 class="pgc-sub-review-title">Mentor feedback</h3><ul class="pgc-sub-rubric">';
	foreach ( $a['rubric'] as $r ) {
		$item  = isset( $review['items'][ $r['id'] ] ) ? $review['items'][ $r['id'] ] : array( 'met' => false, 'comment' => '' );
		$html .= '<li class="' . ( $item['met'] ? 'is-met' : 'is-unmet' ) . '"><strong>' . ( $item['met'] ? 'Met' : 'Not met yet' ) . ':</strong> ' . esc_html( $r['text'] );
		if ( '' !== $item['comment'] ) {
			$html .= '<p class="pgc-sub-comment">' . nl2br( esc_html( $item['comment'] ) ) . '</p>';
		}
		$html .= '</li>';
	}
	$html .= '</ul>';
	if ( '' !== $review['summary'] ) {
		$html .= '<p class="pgc-sub-summary">' . nl2br( esc_html( $review['summary'] ) ) . '</p>';
	}
	return $html . '</div>';
}

/**
 * The project section under a lesson: the rubric and, for enrolled learners, the hand-in form
 * and the review status; a read-only preview for editors; '' for lessons without an assignment.
 */
function prospergenics_courses_assignment_html( $lesson, $user_id, $enrolled ) {
	$a = prospergenics_courses_get_assignment( $lesson->ID );
	if ( ! $a ) {
		return '';
	}
	$sub  = $enrolled ? prospergenics_courses_get_submission( $user_id, $lesson->ID ) : null;
	$data = $sub ? prospergenics_courses_submission_data( $sub ) : null;

	$html  = '<section id="pgc-project" class="pgc-project" aria-labelledby="pgc-project-title">';
	$html .= '<h2 id="pgc-project-title" class="pgc-project-title">Your project</h2>';
	$html .= '<p class="pgc-project-intro">' . esc_html( $a['required'] ? 'Hand in a link to your project. A mentor reviews it and this lesson completes when the project is approved.' : 'Hand in a link to your project to get feedback from a mentor. This lesson does not wait for the review.' ) . '</p>';
	$html .= '<h3 class="pgc-project-sub">How it is reviewed</h3><ul class="pgc-sub-rubric pgc-sub-rubric--plain">';
	foreach ( $a['rubric'] as $r ) {
		$html .= '<li>' . esc_html( $r['text'] ) . '</li>';
	}
	$html .= '</ul>';

	if ( ! $enrolled ) {
		$html .= '<p class="pgc-muted">You are previewing this assignment as an editor. Enrolled learners hand in their link and notes here; reviewing happens on the instructor dashboard.</p>';
		return $html . '</section>';
	}
	if ( $data ) {
		$html .= '<div id="pgc-project-status" class="pgc-sub is-' . esc_attr( $data['status'] ) . '"><p>' . prospergenics_courses_submission_badge( $data['status'] ) . ' ';
		$html .= esc_html( sprintf( 'Handed in %s', wp_date( 'j M Y H:i', $data['submitted_at'] ) ) ) . ( $data['round'] > 1 ? esc_html( sprintf( ' (hand-in %d)', $data['round'] ) ) : '' ) . '</p>';
		$html .= '<p>Your link: <a href="' . esc_url( $data['url'] ) . '" rel="nofollow noopener noreferrer ugc" target="_blank">' . esc_html( $data['url'] ) . '<span class="screen-reader-text"> (opens in a new tab)</span></a></p>';
		if ( '' !== $data['notes'] ) {
			$html .= '<p class="pgc-sub-notes">' . nl2br( esc_html( $data['notes'] ) ) . '</p>';
		}
		if ( 'submitted' === $data['status'] ) {
			$html .= '<p class="pgc-muted">A mentor has not reviewed it yet. You will get an email. Until then you can change your link or notes below.</p>';
		}
		if ( 'approved' === $data['status'] ) {
			$html .= '<p class="pgc-done-note">' . prospergenics_courses_icon( 'check' ) . ' Your project was approved.</p>';
		}
		$html .= prospergenics_courses_review_html( $a, $data ) . '</div>';
	}
	if ( ! $data || 'approved' !== $data['status'] ) {
		$label = ! $data ? 'Hand in your project' : ( 'changes' === $data['status'] ? 'Update your project and hand it in again' : 'Change your link or notes' );
		$html .= '<form class="pgc-project-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
		$html .= '<input type="hidden" name="action" value="pg_courses_submit" /><input type="hidden" name="lesson_id" value="' . (int) $lesson->ID . '" />';
		$html .= wp_nonce_field( 'pg_courses_submit_' . $lesson->ID, '_wpnonce', false, false );
		$html .= '<h3 class="pgc-project-sub">' . esc_html( $label ) . '</h3>';
		$html .= '<div class="pgc-field"><label for="pgc-project-url">Link to your project (GitHub repository or live site)</label>';
		$html .= '<input id="pgc-project-url" name="project_url" type="url" inputmode="url" required maxlength="500" placeholder="https://github.com/you/your-project" value="' . esc_attr( $data ? $data['url'] : '' ) . '" /></div>';
		$html .= '<div class="pgc-field"><label for="pgc-project-notes">Notes for your mentor (optional)</label>';
		$html .= '<textarea id="pgc-project-notes" name="project_notes" rows="4" maxlength="3000">' . esc_textarea( $data ? $data['notes'] : '' ) . '</textarea></div>';
		$html .= '<button type="submit" class="pgc-btn">' . esc_html( $data ? 'Hand in again' : 'Hand in project' ) . '</button></form>';
	}
	return $html . '</section>';
}

/* ------------------------------------------------------------------ mentor queue (instructor dashboard) */

/** One submission with its review form. */
function prospergenics_courses_review_form_html( $sub ) {
	$data    = prospergenics_courses_submission_data( $sub );
	$lesson  = get_post( $data['lesson'] );
	$a       = $lesson ? prospergenics_courses_get_assignment( $lesson->ID, true ) : null;
	$learner = get_userdata( $data['learner'] );
	if ( ! $a ) {
		return '';
	}
	$course = get_the_title( $data['course'] );
	$name   = $learner ? $learner->display_name : '(deleted account)';
	$html   = '<details class="pgc-review" open><summary>' . esc_html( $name ) . ': ' . esc_html( get_the_title( $lesson ) ) . ' <span class="pgc-module-meta">' . esc_html( $course . ', handed in ' . wp_date( 'j M Y H:i', $data['submitted_at'] ) . ( $data['round'] > 1 ? ' (hand-in ' . $data['round'] . ')' : '' ) ) . '</span></summary>';
	$html  .= '<p>Link: <a href="' . esc_url( $data['url'] ) . '" rel="nofollow noopener noreferrer ugc" target="_blank">' . esc_html( $data['url'] ) . '<span class="screen-reader-text"> (opens in a new tab)</span></a></p>';
	if ( '' !== $data['notes'] ) {
		$html .= '<p class="pgc-sub-notes">' . nl2br( esc_html( $data['notes'] ) ) . '</p>';
	}
	$html .= '<form class="pgc-review-form" method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
	$html .= '<input type="hidden" name="action" value="pg_courses_review" /><input type="hidden" name="submission_id" value="' . (int) $sub->ID . '" />';
	$html .= wp_nonce_field( 'pg_courses_review_' . $sub->ID, '_wpnonce', false, false );
	foreach ( $a['rubric'] as $r ) {
		$base  = 'pgr-' . (int) $sub->ID . '-' . $r['id'];
		$html .= '<fieldset class="pgc-review-item"><legend>' . esc_html( $r['text'] ) . '</legend>';
		$html .= '<div class="pgc-quiz-option"><input type="checkbox" id="' . esc_attr( $base ) . '-met" name="rubric[' . esc_attr( $r['id'] ) . '][met]" value="1" /> <label for="' . esc_attr( $base ) . '-met">Met<span class="screen-reader-text">: ' . esc_html( $r['text'] ) . '</span></label></div>';
		$html .= '<div class="pgc-field"><label for="' . esc_attr( $base ) . '-c">Comment (optional)<span class="screen-reader-text"> on: ' . esc_html( $r['text'] ) . '</span></label><textarea id="' . esc_attr( $base ) . '-c" name="rubric[' . esc_attr( $r['id'] ) . '][comment]" rows="2" maxlength="1200"></textarea></div></fieldset>';
	}
	$html .= '<div class="pgc-field"><label for="pgr-' . (int) $sub->ID . '-sum">Summary for the learner</label><textarea id="pgr-' . (int) $sub->ID . '-sum" name="summary" rows="3" maxlength="3000"></textarea></div>';
	$html .= '<div class="pgc-actions"><button type="submit" class="pgc-btn pgc-btn--small" name="decision" value="approve">Approve</button> ';
	$html .= '<button type="submit" class="pgc-btn pgc-btn--ghost pgc-btn--small" name="decision" value="changes">Request changes</button></div>';
	return $html . '</form></details>';
}

/** The dashboard block: the review queue for these courses ('' when no course has an assignment). */
function prospergenics_courses_review_queue_html( array $courses ) {
	$has = false;
	foreach ( $courses as $c ) {
		foreach ( prospergenics_courses_flat_lessons( $c->ID ) as $l ) {
			if ( prospergenics_courses_lesson_has_assignment( $l->ID ) ) {
				$has = true;
				break 2;
			}
		}
	}
	if ( ! $has ) {
		return '';
	}
	$queue = prospergenics_courses_review_queue( $courses );
	$html  = '<section id="pgc-reviews" class="pgc-reviews" aria-labelledby="pgc-reviews-title"><h2 id="pgc-reviews-title" class="pgc-h2">Project reviews</h2>';
	$html .= '<p class="pgc-muted">Projects learners handed in, oldest first. Tick what is met, add comments, then approve or request changes. The learner is emailed.</p>';
	if ( ! $queue['pending'] ) {
		$html .= '<p class="pgc-muted"><strong>Nothing waiting for review.</strong></p>';
	}
	foreach ( $queue['pending'] as $sub ) {
		$html .= prospergenics_courses_review_form_html( $sub );
	}
	if ( $queue['reviewed'] ) {
		$html .= '<details class="pgc-reviews-done"><summary>Recently reviewed (' . count( $queue['reviewed'] ) . ')</summary><ul class="pgc-reviews-list">';
		foreach ( $queue['reviewed'] as $sub ) {
			$d       = prospergenics_courses_submission_data( $sub );
			$learner = get_userdata( $d['learner'] );
			$html   .= '<li>' . prospergenics_courses_submission_badge( $d['status'] ) . ' ' . esc_html( ( $learner ? $learner->display_name : '(deleted account)' ) . ': ' . get_the_title( $d['lesson'] ) . ' (' . get_the_title( $d['course'] ) . ')' ) . '</li>';
		}
		$html .= '</ul></details>';
	}
	return $html . '</section>';
}

/* ------------------------------------------------------------------ privacy */

add_filter( 'wp_privacy_personal_data_exporters', function ( $exporters ) {
	$exporters['prospergenics-course-projects'] = array(
		'exporter_friendly_name' => 'ProsperGenics course projects',
		'callback'               => function ( $email, $page = 1 ) {
			$user  = get_user_by( 'email', $email );
			$items = array();
			if ( $user ) {
				$subs = get_posts( array( 'post_type' => 'pg_submission', 'post_status' => 'any', 'author' => (int) $user->ID, 'posts_per_page' => -1, 'suppress_filters' => true, 'no_found_rows' => true ) );
				foreach ( $subs as $sub ) {
					$d      = prospergenics_courses_submission_data( $sub );
					$labels = prospergenics_courses_submission_statuses();
					$rows   = array(
						'Lesson'       => get_the_title( $d['lesson'] ),
						'Link'         => $d['url'],
						'Notes'        => $d['notes'],
						'Status'       => isset( $labels[ $d['status'] ] ) ? $labels[ $d['status'] ] : $d['status'],
						'Handed in'    => $d['submitted_at'] ? gmdate( 'Y-m-d H:i', $d['submitted_at'] ) . ' UTC' : '',
						'Mentor summary' => $d['review'] ? $d['review']['summary'] : '',
					);
					$data = array();
					foreach ( $rows as $k => $v ) {
						if ( '' !== (string) $v ) {
							$data[] = array( 'name' => $k, 'value' => (string) $v );
						}
					}
					$items[] = array(
						'group_id'          => 'prospergenics-course-projects',
						'group_label'       => 'Course projects',
						'group_description' => 'Projects you handed in for review and the feedback you received.',
						'item_id'           => 'pg-submission-' . (int) $sub->ID,
						'data'              => $data,
					);
				}
			}
			return array( 'data' => $items, 'done' => true );
		},
	);
	return $exporters;
} );

// The learner's submissions go with the rest of their learning records (privacy.php).
add_action( 'delete_user', function ( $user_id ) {
	prospergenics_courses_delete_submissions( array( 'author' => (int) $user_id ) );
}, 5 );
add_filter( 'wp_privacy_personal_data_erasers', function ( $erasers ) {
	$erasers['prospergenics-course-projects'] = array(
		'eraser_friendly_name' => 'ProsperGenics course projects',
		'callback'             => function ( $email, $page = 1 ) {
			$user = get_user_by( 'email', $email );
			$n    = $user ? prospergenics_courses_delete_submissions( array( 'author' => (int) $user->ID ) ) : 0;
			return array( 'items_removed' => $n > 0, 'items_retained' => false, 'messages' => array(), 'done' => true );
		},
	);
	return $erasers;
} );

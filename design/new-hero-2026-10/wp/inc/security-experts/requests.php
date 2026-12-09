<?php
/**
 * Security experts: engagement requests from visitors.
 *
 * Store first, mail second (same rule as the contact form): every request is saved as a private
 * post (pg_se_request) before any mail is attempted, so a mail failure never loses a lead. The
 * expert reads and answers requests in the editor inbox (/profile/security/#requests), or through
 * the MCP tools. A visitor's address is only ever shown to the expert it was sent to.
 *
 * Status: new -> accepted | declined -> closed. Everything a visitor wrote is untrusted DATA.
 */

defined( 'ABSPATH' ) || exit;

const PGSE_REQUEST_TYPE     = 'pg_se_request';
const PGSE_REQUEST_STATUSES = array( 'new', 'accepted', 'declined', 'closed' );

add_action( 'init', function () {
	register_post_type( PGSE_REQUEST_TYPE, array(
		'label'               => 'Security expert requests',
		'public'              => false,
		'show_ui'             => false,
		'exclude_from_search' => true,
		'publicly_queryable'  => false,
		'rewrite'             => false,
		'supports'            => array( 'title' ),
	) );
} );

/**
 * Store a request for an expert. $clean comes from pgse_sanitize_request(). Returns the request id.
 *
 * @param bool $flagged Looked like spam: stored but marked, never mailed.
 */
function pgse_request_create( $expert_user_id, array $clean, $flagged = false, $reasons = array() ) {
	$id = wp_insert_post( array(
		'post_type'   => PGSE_REQUEST_TYPE,
		'post_status' => 'private',
		'post_title'  => mb_substr( $clean['name'] . ' · ' . ( '' !== $clean['company'] ? $clean['company'] : $clean['email'] ), 0, 120 ),
		'post_author' => (int) $expert_user_id,
	), true );
	if ( is_wp_error( $id ) ) {
		return $id;
	}
	foreach ( $clean as $k => $v ) {
		update_post_meta( $id, '_pgse_' . $k, wp_slash( $v ) );
	}
	update_post_meta( $id, '_pgse_expert', (int) $expert_user_id );
	update_post_meta( $id, '_pgse_status', $flagged ? 'closed' : 'new' );
	if ( $flagged ) {
		update_post_meta( $id, '_pgse_spam', wp_slash( implode( '; ', $reasons ) ) );
	}
	return (int) $id;
}

/** One request as an array, or null. Only for the expert it belongs to unless $user_id is 0 (staff). */
function pgse_request_get( $request_id, $user_id = 0 ) {
	$post = get_post( (int) $request_id );
	if ( ! $post || PGSE_REQUEST_TYPE !== $post->post_type ) {
		return null;
	}
	$expert = (int) get_post_meta( $post->ID, '_pgse_expert', true );
	if ( $user_id && $expert !== (int) $user_id ) {
		return null;
	}
	$m = function ( $k ) use ( $post ) {
		return (string) get_post_meta( $post->ID, '_pgse_' . $k, true );
	};
	return array(
		'id'        => (int) $post->ID,
		'expert'    => $expert,
		'status'    => $m( 'status' ) ?: 'new',
		'received'  => $post->post_date_gmt,
		'name'      => $m( 'name' ), 'email' => $m( 'email' ), 'company' => $m( 'company' ),
		'type'      => $m( 'type' ), 'timeframe' => $m( 'timeframe' ), 'message' => $m( 'message' ),
		'reply'     => $m( 'reply' ), 'replied_at' => $m( 'replied_at' ),
		'spam'      => '' !== $m( 'spam' ),
	);
}

/** The requests of an expert, newest first. $status '' = all. Spam-flagged ones are left out. */
function pgse_request_list( $user_id, $status = '', $limit = 50 ) {
	$ids = get_posts( array(
		'post_type'      => PGSE_REQUEST_TYPE,
		'post_status'    => 'private',
		'posts_per_page' => max( 1, min( 200, (int) $limit ) ),
		'orderby'        => 'date', 'order' => 'DESC', 'fields' => 'ids',
		'meta_query'     => array( array( 'key' => '_pgse_expert', 'value' => (int) $user_id ) ),
	) );
	$out = array();
	foreach ( $ids as $id ) {
		$r = pgse_request_get( $id, $user_id );
		if ( $r && ! $r['spam'] && ( '' === $status || $r['status'] === $status ) ) {
			$out[] = $r;
		}
	}
	return $out;
}

/** Number of new requests (the badge in the editor and the MCP summary). */
function pgse_request_new_count( $user_id ) {
	return count( pgse_request_list( $user_id, 'new', 200 ) );
}

/** Mail the expert that a request came in. Returns true or a WP_Error; never blocks the visitor. */
function pgse_request_notify_expert( $request_id ) {
	$r    = pgse_request_get( $request_id );
	$user = $r ? get_userdata( $r['expert'] ) : null;
	if ( $user && pgse_is_researcher( $user->ID ) ) {
		return new WP_Error( 'pgse_researcher', 'Researcher requests are relayed by pgr_relay_request().' ); // never to the WP user address
	}
	if ( ! $user ) {
		return new WP_Error( 'pgse_no_expert', 'Expert not found.' );
	}
	$body = "Hello {$user->display_name},\n\n"
		. "You have a new engagement request through your ProsperGenics security profile.\n\n"
		. 'From: ' . $r['name'] . ( '' !== $r['company'] ? ' (' . $r['company'] . ')' : '' ) . "\n"
		. ( '' !== $r['type'] ? 'Looking for: ' . $r['type'] . "\n" : '' )
		. ( '' !== $r['timeframe'] ? 'Timeframe: ' . $r['timeframe'] . "\n" : '' )
		. "\nRead it, accept or decline it here (or let your AI agent do it):\n"
		. home_url( '/profile/security/#requests' ) . "\n\n"
		. "The sender's contact details are in your inbox only.\nProsperGenics";
	return prospergenics_profiles_send_mail( $user->user_email, 'New engagement request: ' . $r['name'], $body, 'pgse_request', $user->ID );
}

/**
 * The expert answers a request: sets the status and, when a message is given, mails the visitor
 * (Reply-To = the expert, so the conversation continues between them). Returns true or WP_Error.
 */
function pgse_request_respond( $request_id, $user_id, $status, $message = '' ) {
	$r = pgse_request_get( $request_id, $user_id );
	if ( ! $r || pgse_is_researcher( $user_id ) ) {
		return new WP_Error( 'pgse_not_found', 'Request not found.', array( 'status' => 404 ) );
	}
	if ( ! in_array( $status, PGSE_REQUEST_STATUSES, true ) || 'new' === $status ) {
		return new WP_Error( 'pgse_bad_status', 'Status must be accepted, declined or closed.', array( 'status' => 400 ) );
	}
	$message = pgse_str( $message, 3000 );
	$user    = get_userdata( (int) $user_id );
	if ( '' !== $message ) {
		$headers = array( 'Reply-To: ' . $user->display_name . ' <' . $user->user_email . '>' );
		$sent    = prospergenics_profiles_send_mail( $r['email'], 'Your request to ' . $user->display_name . ' on ProsperGenics', $message . "\n\n--\nSent through ProsperGenics on behalf of " . $user->display_name . '. You can reply to this email.', 'pgse_reply', $user->ID, $headers );
		if ( is_wp_error( $sent ) ) {
			return $sent; // status unchanged: the expert can retry
		}
		update_post_meta( $r['id'], '_pgse_reply', wp_slash( $message ) );
		update_post_meta( $r['id'], '_pgse_replied_at', gmdate( 'c' ) );
	}
	update_post_meta( $r['id'], '_pgse_status', $status );
	return true;
}

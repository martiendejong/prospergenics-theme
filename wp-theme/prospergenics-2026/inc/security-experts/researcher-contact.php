<?php
/**
 * Security researchers: the contact relay and the account invitation.
 *
 * CONTACT (only where staff switched it on, default OFF): a visitor writes on the researcher's page,
 * ProsperGenics relays the message to the address the researcher gave us, FROM info@prospergenics.com,
 * Reply-To = the visitor. The message goes ONLY to the researcher (no Bcc, no team copy). The researcher's
 * address never leaves the server (not in HTML, JSON-LD or any JSON); the visitor's address is only seen by the
 * researcher, and the form says so.
 *
 * WHAT IS KEPT (the privacy text on the form says exactly this): the message is written to the relay table first (so a crash
 * cannot lose it) and wiped as soon as the mail server has accepted it; then only metadata stays (time, researcher, status,
 * message id) for 12 months. If delivery FAILS the full message stays for 30 days so staff can retry or forward it from
 * wp-admin; the admin is told by mail that a relay failed, without the content. Spam-flagged messages are not kept at all.
 *
 * INVITATION (mode "account"): a mail with a single-use link (7 days) to the address we know. The link opens a
 * page with a button (so mail scanners do not use it up); the button creates a normal WordPress password-reset
 * key and sends the person to wp-login.php to choose a password. Setting the password also proves the address.
 */

defined( 'ABSPATH' ) || exit;

const PGR_RATE_PER_RESEARCHER_DAY = 10;
const PGR_RATE_PER_VISITOR_DAY    = 1;
const PGR_RATE_GLOBAL_HOUR        = 30;
const PGR_META_INVITE_TOKEN       = '_pgr_invite_token';
const PGR_INVITE_TTL              = 7 * DAY_IN_SECONDS;

/* ───────────────────────── relay: pure builders ───────────────────────── */

/** A visitor-written name made safe for a header display name and a subject (no line breaks, quotes, angle brackets or commas). */
function pgr_header_text( $s, $max = 60 ) {
	$s = preg_replace( '/[\r\n\t"<>,;:\\\\]+/', ' ', (string) $s );
	return trim( mb_substr( preg_replace( '/\s+/', ' ', $s ), 0, $max ) );
}

/**
 * The mail to the researcher. Pure (no WordPress): returns [ subject, body, headers ].
 * The visitor's address goes in Reply-To (and in the body, so a mail client that hides it still shows it).
 *
 * @param array $clean Sanitized request (pgse_sanitize_request): name, email, company, message.
 */
function pgr_relay_message( $researcher_name, array $clean, $kind = 'researcher' ) {
	$vname   = pgr_header_text( $clean['name'] );
	$subject = 'Introduction via ProsperGenics: ' . ( '' !== $vname ? $vname : 'a visitor' );
	$body    = 'Hello ' . pgr_header_text( $researcher_name, 80 ) . ",\n\n"
		. ( 'team' === $kind
			? "Someone used the contact form on your page at ProsperGenics and would like to get in touch. ProsperGenics passes the message on; we do not know more than what is below.\n\n"
			: "Someone read your credit page on ProsperGenics and would like to get in touch. ProsperGenics passes the message on; we do not know more than what is below.\n\n" )
		. 'From: ' . $clean['name'] . ( '' !== $clean['company'] ? ' (' . $clean['company'] . ')' : '' ) . "\n"
		. 'Email: ' . $clean['email'] . "\n\n"
		. "Message:\n" . $clean['message'] . "\n\n"
		. "You can simply reply to this mail: your answer goes straight to the sender. You do not have to answer. If you do not want to be contacted through ProsperGenics, tell us at info@prospergenics.com and we switch the contact form off.\n\n"
		. "--\nSent by ProsperGenics on behalf of a visitor. Nobody else received this message.\n";
	$headers = array( 'Reply-To: ' . ( '' !== $vname ? $vname . ' ' : '' ) . '<' . $clean['email'] . '>' );
	return array( $subject, $body, $headers );
}

/* ───────────────────────── relay: rate limits ───────────────────────── */

/** Counters live in transients; $inc = true counts this attempt. Returns '' (fine) or a message for the visitor. */
function pgr_rate_check( $researcher_id, $visitor_email, $inc = false ) {
	$limits = array(
		'pgr_rl_r_' . (int) $researcher_id                        => array( PGR_RATE_PER_RESEARCHER_DAY, DAY_IN_SECONDS, 'This person has received a lot of messages today. Please try again tomorrow.' ),
		'pgr_rl_v_' . md5( strtolower( (string) $visitor_email ) ) => array( PGR_RATE_PER_VISITOR_DAY, DAY_IN_SECONDS, 'You already sent a few messages today. Please wait until tomorrow.' ),
		'pgr_rl_g'                                                 => array( PGR_RATE_GLOBAL_HOUR, HOUR_IN_SECONDS, 'Many messages are coming in right now. Please try again in an hour.' ),
	);
	$msg = '';
	foreach ( $limits as $key => $l ) {
		$n = (int) get_transient( $key );
		if ( $n >= $l[0] && '' === $msg ) {
			$msg = $l[2];
		}
	}
	if ( '' === $msg && $inc ) {
		foreach ( $limits as $key => $l ) {
			set_transient( $key, (int) get_transient( $key ) + 1, $l[1] );
		}
	}
	return $msg;
}

/* ───────────────────────── relay: the form post ───────────────────────── */

/** Handle the visitor's post on a researcher page. Always ends in a redirect (or a 404 when contact is off). */
function pgr_handle_contact_post( array $e ) {
	$back = $e['url'];
	if ( empty( $e['contact'] ) ) {
		wp_die( 'This page does not take messages.', '', array( 'response' => 404 ) ); // contact OFF: no form, no endpoint
	}
	if ( ! isset( $_POST['_pgse_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['_pgse_nonce'] ), 'pgse_request' ) ) {
		wp_die( 'Security check failed. Please go back and try again.', '', array( 'response' => 403 ) );
	}
	$post = wp_unslash( $_POST );
	unset( $post['type'], $post['timeframe'] ); // researchers have no engagement types
	list( $clean, $errors ) = pgse_sanitize_request( $post, 'researcher' );
	if ( ! $errors ) {
		$limit = pgr_rate_check( $e['user_id'], $clean['email'] );
		if ( '' !== $limit ) {
			$errors['limit'] = $limit;
		}
	}
	if ( $errors ) {
		$tok = bin2hex( random_bytes( 8 ) );
		set_transient( 'pgse_form_' . $tok, array( 'errors' => array_values( $errors ), 'old' => $clean ), 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'pgse_err', $tok, $back ) . '#request' );
		exit;
	}
	// Plug-in point for the shared form guard (background human/AI checks, "adds nothing for the recipient" rules, optional captcha).
	// A guard returns array( 'needs_confirmation' => bool, 'notice' => string ). Without a guard nothing changes: the interim
	// guard is the honeypot, the minimum fill time and the rate limits (prospergenics_spam_reasons + pgr_rate_check).
	$verdict = (array) apply_filters( 'pgr_contact_guard', array( 'needs_confirmation' => false, 'notice' => '' ), $clean, $post, $e );
	if ( ! empty( $verdict['needs_confirmation'] ) && empty( $post['pgr_confirm_send'] ) ) {
		$tok = bin2hex( random_bytes( 8 ) );
		set_transient( 'pgse_form_' . $tok, array( 'flagged' => ( '' !== (string) $verdict['notice'] ? (string) $verdict['notice'] : 'This message was categorized as spam.' ), 'old' => $clean ), 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'pgse_err', $tok, $back ) . '#request' );
		exit;
	}
	$reasons = prospergenics_spam_reasons( $clean['message'], $post );
	if ( ! $reasons ) {
		pgr_rate_check( $e['user_id'], $clean['email'], true );
	}
	$out = pgr_relay_submit( $clean, (int) $e['user_id'], $reasons );
	// A bot-flagged message looks the same as a delivered one (no signal for bots); a real delivery failure is told honestly.
	wp_safe_redirect( add_query_arg( 'pgse_sent', 'failed' === $out['status'] ? 'failed' : 'ok', $back ) . '#request' );
	exit;
}

/* ───────────────────────── relay: send, log, retry ───────────────────────── */

const PGR_FAILED_RETENTION_DAYS = 30;
const PGR_META_RETENTION_DAYS   = 365;
const PGR_PURGE_HOOK            = 'pgr_relay_purge_cron';

/** A fresh Message-ID for one send attempt (so the log can say which message the mail server accepted). */
function pgr_new_message_id() {
	$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
	return '<pgr.' . bin2hex( random_bytes( 12 ) ) . '@' . ( '' !== $host ? $host : 'prospergenics.com' ) . '>';
}

/**
 * Hand one message to the mail server. From = info@prospergenics.com (forced for this mail only); when the server refuses that
 * sender, the same mail goes out once more with the site's default sender. "ok" means ACCEPTED by the mail server, not delivered or read.
 *
 * @param array $clean Sanitized request: name, email, company, message.
 * @return array{ok:bool,from:string,error:string,message_id:string}
 */
function pgr_relay_deliver( $researcher_id, array $clean ) {
	$out  = array( 'ok' => false, 'from' => '', 'error' => '', 'message_id' => '' );
	$user = get_userdata( (int) $researcher_id );
	$team = function_exists( 'pgt_is_team_user' ) && pgt_is_team_user( $researcher_id ); // a team member's page uses the same relay
	if ( ! $user || ( $team ? ! pgt_contact_active( $researcher_id ) : ( ! pgse_is_researcher( $researcher_id ) || ! pgr_contact_active( $researcher_id ) ) ) ) {
		$out['error'] = 'Contact is off or the researcher is unknown.';
		return $out;
	}
	list( $subject, $body, $headers ) = pgr_relay_message( $user->display_name, $clean, $team ? 'team' : 'researcher' );
	$to   = pgr_known_email( $researcher_id );
	$from = pgr_relay_from();
	$mid  = pgr_new_message_id();
	$res  = pgr_send_mail( $to, $subject, $body, 'pgr_relay', (int) $researcher_id, $headers, $from, 'ProsperGenics', $mid );
	if ( is_wp_error( $res ) ) {
		$out['error'] = $res->get_error_message();
		$mid          = pgr_new_message_id();
		$res          = pgr_send_mail( $to, $subject, $body, 'pgr_relay', (int) $researcher_id, $headers, '', '', $mid );
		$out['from']  = is_wp_error( $res ) ? '' : 'default';
		if ( is_wp_error( $res ) ) {
			$out['error'] .= ' / ' . $res->get_error_message();
		}
	} else {
		$out['from'] = $from;
	}
	$out['ok']         = ! is_wp_error( $res );
	$out['message_id'] = $out['ok'] ? $mid : '';
	if ( $out['ok'] ) {
		$out['error'] = ''; // a fallback sender is visible in "from"; no error to report
	}
	return $out;
}

/**
 * The whole relay of one visitor message: write it down first, send, then wipe it (success) or keep it for staff (failure).
 * Spam-flagged messages are not relayed and not kept (only a metadata row with the reasons).
 *
 * @param string[] $spam_reasons Reasons from prospergenics_spam_reasons(); non-empty = flagged.
 * @return array{status:string,row:int}  status sent | failed | spam
 */
function pgr_relay_submit( array $clean, $researcher_id, array $spam_reasons = array() ) {
	if ( $spam_reasons ) {
		return array( 'status' => 'spam', 'row' => pgr_log_insert( array( 'researcher_id' => (int) $researcher_id, 'status' => 'spam', 'error' => implode( '; ', $spam_reasons ) ) ) );
	}
	$row = pgr_log_insert( array( 'researcher_id' => (int) $researcher_id, 'status' => 'pending', 'payload' => wp_json_encode( $clean ) ) );
	$out = pgr_relay_deliver( $researcher_id, $clean );
	pgr_relay_finish( $row, $out, 1 );
	if ( ! $out['ok'] ) {
		pgr_notify_relay_failed( $row );
	}
	return array( 'status' => $out['ok'] ? 'sent' : 'failed', 'row' => $row );
}

/** Record the outcome: success wipes the message, failure keeps it. */
function pgr_relay_finish( $row_id, array $out, $attempts ) {
	if ( $out['ok'] ) {
		pgr_log_update( $row_id, array( 'status' => 'sent', 'message_id' => $out['message_id'], 'from_used' => $out['from'], 'error' => '', 'attempts' => (int) $attempts, 'payload' => null ) );
	} else {
		pgr_log_update( $row_id, array( 'status' => 'failed', 'from_used' => '', 'error' => mb_substr( $out['error'], 0, 500 ), 'attempts' => (int) $attempts ) );
	}
}

/** Tell the admin that a relay failed. Never contains the message or the visitor's details. */
function pgr_notify_relay_failed( $row_id ) {
	return prospergenics_profiles_send_mail(
		get_option( 'admin_email' ),
		'Researcher contact relay failed, see the log',
		"A message for a security researcher could not be handed to the mail server. The content is not in this mail.\n\nSee, retry or forward it (kept for " . PGR_FAILED_RETENTION_DAYS . " days):\n" . admin_url( 'users.php?page=pgr-researchers#pgr-failed' ) . "\n",
		'pgr_relay_failed',
		0
	);
}

/** Staff: send a failed message again. Returns [ ok, message ]. */
function pgr_relay_retry( $row_id ) {
	$row = pgr_log_get( $row_id );
	if ( ! $row || 'failed' !== $row['status'] || empty( $row['payload'] ) ) {
		return array( false, 'Nothing to retry for this entry.' );
	}
	$clean = json_decode( (string) $row['payload'], true );
	if ( ! is_array( $clean ) ) {
		return array( false, 'The stored message is unreadable.' );
	}
	$out = pgr_relay_deliver( (int) $row['researcher_id'], $clean );
	pgr_relay_finish( $row_id, $out, (int) $row['attempts'] + 1 );
	return array( $out['ok'], $out['ok'] ? 'Handed to the mail server again; the message was wiped from the log.' : 'Still failing: ' . $out['error'] );
}

/** Staff: forward a failed message to a staff address (the payload stays until it is retried, discarded or purged). */
function pgr_relay_forward( $row_id, $to ) {
	$row = pgr_log_get( $row_id );
	$c   = $row && ! empty( $row['payload'] ) ? json_decode( (string) $row['payload'], true ) : null;
	$u   = $row ? get_userdata( (int) $row['researcher_id'] ) : null;
	if ( ! is_array( $c ) || ! is_email( $to ) ) {
		return array( false, 'Nothing to forward.' );
	}
	$body = 'This message for ' . ( $u ? $u->display_name : 'a researcher' ) . " could not be relayed and is forwarded to you by staff.\n\nFrom: " . $c['name'] . ( ! empty( $c['company'] ) ? ' (' . $c['company'] . ')' : '' ) . "\nEmail: " . $c['email'] . "\n\nMessage:\n" . $c['message'] . "\n";
	$res  = prospergenics_profiles_send_mail( $to, 'Forwarded researcher message (relay failed)', $body, 'pgr_relay_forward', 0 );
	return array( ! is_wp_error( $res ), is_wp_error( $res ) ? $res->get_error_message() : 'Forwarded to ' . pgr_mask_email( $to ) . '.' );
}

/** Staff: drop the stored message without sending it. */
function pgr_relay_discard( $row_id ) {
	$row = pgr_log_get( $row_id );
	if ( ! $row || 'failed' !== $row['status'] ) {
		return false;
	}
	pgr_log_update( $row_id, array( 'status' => 'discarded', 'payload' => null ) );
	return true;
}

/** Retention: stored messages lose their content after 30 days, every row goes after 12 months. */
function pgr_relay_purge( $now = null ) {
	$now = null === $now ? time() : (int) $now;
	pgr_log_purge( gmdate( 'Y-m-d H:i:s', $now - PGR_FAILED_RETENTION_DAYS * DAY_IN_SECONDS ), gmdate( 'Y-m-d H:i:s', $now - PGR_META_RETENTION_DAYS * DAY_IN_SECONDS ) );
}
add_action( PGR_PURGE_HOOK, 'pgr_relay_purge' );
add_action( 'init', function () {
	if ( ! wp_next_scheduled( PGR_PURGE_HOOK ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', PGR_PURGE_HOOK );
	}
} );

/* ───────────────────────── relay log table ───────────────────────── */

const PGR_LOG_DB_VERSION = '2';

function pgr_log_table() {
	global $wpdb;
	return $wpdb->prefix . 'pgr_relay';
}

/** Create the table once (dbDelta; cheap option check on every request). v2 is a new table; the first draft table (pgr_relay_log, test site only) is simply no longer used. */
function pgr_log_install() {
	global $wpdb;
	if ( ! isset( $wpdb ) || get_option( 'pgr_relay_log_version' ) === PGR_LOG_DB_VERSION ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . pgr_log_table() . ' (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		created_gmt datetime NOT NULL,
		researcher_id bigint(20) unsigned NOT NULL DEFAULT 0,
		status varchar(12) NOT NULL DEFAULT \'pending\',
		message_id varchar(190) NOT NULL DEFAULT \'\',
		from_used varchar(190) NOT NULL DEFAULT \'\',
		attempts smallint(5) unsigned NOT NULL DEFAULT 0,
		error text NULL,
		payload longtext NULL,
		PRIMARY KEY  (id)
	) ' . $wpdb->get_charset_collate() . ';' );
	update_option( 'pgr_relay_log_version', PGR_LOG_DB_VERSION, false );
}
add_action( 'init', 'pgr_log_install' );

/** Insert a row; returns its id (0 when the database refused). */
function pgr_log_insert( array $row ) {
	global $wpdb;
	if ( ! isset( $wpdb ) ) {
		return 0;
	}
	pgr_log_install();
	$ok = $wpdb->insert( pgr_log_table(), array_merge( array( 'created_gmt' => gmdate( 'Y-m-d H:i:s' ), 'researcher_id' => 0, 'status' => 'pending', 'message_id' => '', 'from_used' => '', 'attempts' => 0, 'error' => '', 'payload' => null ), $row ) );
	if ( false === $ok ) {
		error_log( '[prospergenics] relay log insert failed: ' . $wpdb->last_error ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
		return 0;
	}
	return (int) $wpdb->insert_id;
}

function pgr_log_update( $id, array $data ) {
	global $wpdb;
	if ( isset( $wpdb ) && $id ) {
		$wpdb->update( pgr_log_table(), $data, array( 'id' => (int) $id ) );
	}
}

function pgr_log_get( $id ) {
	global $wpdb;
	if ( ! isset( $wpdb ) ) {
		return null;
	}
	$r = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . pgr_log_table() . ' WHERE id = %d', (int) $id ), ARRAY_A ); // phpcs:ignore WordPress.DB
	return is_array( $r ) ? $r : null;
}

/** Metadata of the latest rows (no message text). */
function pgr_recent_relays( $limit = 20 ) {
	global $wpdb;
	if ( ! isset( $wpdb ) ) {
		return array();
	}
	pgr_log_install();
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, created_gmt, researcher_id, status, message_id, from_used, attempts, error FROM ' . pgr_log_table() . ' ORDER BY id DESC LIMIT %d', (int) $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
	return is_array( $rows ) ? $rows : array();
}

/** Failed relays that still hold their message (for the staff list). */
function pgr_failed_relays( $limit = 50 ) {
	global $wpdb;
	if ( ! isset( $wpdb ) ) {
		return array();
	}
	pgr_log_install();
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . pgr_log_table() . " WHERE status = 'failed' AND payload IS NOT NULL ORDER BY id DESC LIMIT %d", (int) $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
	return is_array( $rows ) ? $rows : array();
}

function pgr_log_purge( $stored_cutoff, $all_cutoff ) {
	global $wpdb;
	if ( ! isset( $wpdb ) ) {
		return;
	}
	$wpdb->query( $wpdb->prepare( 'UPDATE ' . pgr_log_table() . ' SET payload = NULL WHERE payload IS NOT NULL AND created_gmt < %s', $stored_cutoff ) ); // phpcs:ignore WordPress.DB
	$wpdb->query( $wpdb->prepare( 'DELETE FROM ' . pgr_log_table() . ' WHERE created_gmt < %s', $all_cutoff ) ); // phpcs:ignore WordPress.DB
}

/* ───────────────────────── account invitation ───────────────────────── */

/** The invitation mail. Pure. */
function pgr_invite_message( $name, $link, $profile_url ) {
	$subject = 'Your credit page on ProsperGenics: set up your account';
	$body    = 'Hello ' . pgr_header_text( $name, 80 ) . ",\n\n"
		. "You gave us your written yes to being credited on ProsperGenics for the security issues you reported. Your credit page is prepared as a draft. You chose to manage it yourself, so we made an account for this email address.\n\n"
		. "Choose your password here (the link works once and for 7 days):\n" . $link . "\n\n"
		. "After that you can open your page at " . home_url( '/profile/security/' ) . " and change what it says. A few rules:\n"
		. "- Nothing is public until ProsperGenics has looked at it, and changes to a published page are reviewed first as well.\n"
		. "- Please do not add technical details of findings that are not fixed everywhere yet.\n"
		. "- Your email address is never shown on the page.\n\n"
		. "Your page will be at: " . $profile_url . "\n"
		. "If you did not ask for this, or you prefer that we manage the page for you, just reply or write to info@prospergenics.com.\n\n"
		. "ProsperGenics\n";
	return array( $subject, $body );
}

/** Staff action: mail the invitation. Returns [ ok, message ]. */
function pgr_invite( $user_id ) {
	$user = get_userdata( (int) $user_id );
	if ( ! $user || ! pgse_is_researcher( $user_id ) ) {
		return array( false, 'Not a security researcher.' );
	}
	if ( 'account' !== pgr_mode( $user_id ) ) {
		return array( false, 'Set the mode to "own account" first.' );
	}
	$email = pgr_known_email( $user_id );
	if ( '' === $email ) {
		return array( false, 'There is no known email address for this person.' );
	}
	$last = json_decode( (string) get_user_meta( (int) $user_id, PGR_META_INVITED, true ), true );
	if ( is_array( $last ) && isset( $last['time'] ) && time() - (int) $last['time'] < 10 * MINUTE_IN_SECONDS ) {
		return array( false, 'An invitation went out less than 10 minutes ago.' );
	}
	$other = (int) email_exists( $email );
	if ( $other && $other !== (int) $user_id ) {
		return array( false, 'Another account already uses this email address.' );
	}
	if ( strtolower( $user->user_email ) !== $email ) {
		$upd = pgr_without_mail( function () use ( $user_id, $email ) {
			return wp_update_user( array( 'ID' => (int) $user_id, 'user_email' => $email ) );
		} );
		if ( is_wp_error( $upd ) ) {
			return array( false, $upd->get_error_message() );
		}
	}
	$token = bin2hex( random_bytes( 24 ) );
	update_user_meta( (int) $user_id, PGR_META_INVITE_TOKEN, wp_slash( wp_json_encode( array( 'hash' => hash( 'sha256', $token ), 'expires' => time() + PGR_INVITE_TTL ) ) ) );
	$link = add_query_arg( array( 'u' => (int) $user_id, 't' => $token ), home_url( '/security-researchers/join/' ) );
	list( $subject, $body ) = pgr_invite_message( $user->display_name, $link, pgr_profile_url( pgse_slug_for_user( $user_id ) ) );
	$sent = pgr_send_mail( $email, $subject, $body, 'pgr_invite', (int) $user_id );
	update_user_meta( (int) $user_id, PGR_META_INVITED, wp_slash( wp_json_encode( array(
		'time' => time(), 'sent' => ! is_wp_error( $sent ), 'to_sink' => '' !== pgr_mail_sink(), 'error' => is_wp_error( $sent ) ? $sent->get_error_message() : '',
	) ) ) );
	if ( is_wp_error( $sent ) ) {
		return array( false, 'The invitation could not be sent: ' . $sent->get_error_message() );
	}
	return array( true, '' !== pgr_mail_sink() ? 'Invitation sent to the TEST inbox (' . pgr_mail_sink() . '), not to the person.' : 'Invitation sent to ' . pgr_mask_email( $email ) . '.' );
}

/** Is this invitation token valid for the user? (pure given the stored JSON) */
function pgr_invite_token_ok( $stored_json, $token, $now ) {
	$t = json_decode( (string) $stored_json, true );
	return is_array( $t ) && ! empty( $t['hash'] ) && isset( $t['expires'] ) && (int) $t['expires'] >= (int) $now && is_string( $token ) && hash_equals( (string) $t['hash'], hash( 'sha256', $token ) );
}

/** Setting a password through the invitation proves the person controls the address: no second "confirm your email" mail. */
add_action( 'password_reset', function ( $user ) {
	if ( $user instanceof WP_User && pgse_is_researcher( $user->ID ) ) {
		update_user_meta( $user->ID, '_pg_profiles_email_verified', time() );
		foreach ( array( '_pg_profiles_verify_pending', '_pg_profiles_verify_hash', '_pg_profiles_verify_expires' ) as $k ) {
			delete_user_meta( $user->ID, $k );
		}
	}
} );

/** The page behind the invitation link: a button, so a mail scanner opening the link does not use it up. */
function pgr_serve_join() {
	nocache_headers();
	header( 'Referrer-Policy: no-referrer' );
	header( 'X-Robots-Tag: noindex, nofollow' );
	$uid   = isset( $_REQUEST['u'] ) ? (int) $_REQUEST['u'] : 0; // phpcs:ignore WordPress.Security.NonceVerification
	$token = isset( $_REQUEST['t'] ) ? preg_replace( '/[^0-9a-f]/', '', (string) $_REQUEST['t'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
	$ok    = $uid && pgse_is_researcher( $uid ) && 'account' === pgr_mode( $uid ) && pgr_invite_token_ok( get_user_meta( $uid, PGR_META_INVITE_TOKEN, true ), $token, time() );
	$msg   = '';
	if ( $ok && 'POST' === ( isset( $_SERVER['REQUEST_METHOD'] ) ? $_SERVER['REQUEST_METHOD'] : '' ) && isset( $_POST['_pgr_join'] ) && wp_verify_nonce( wp_unslash( $_POST['_pgr_join'] ), 'pgr_join_' . $uid ) ) {
		$user = get_userdata( $uid );
		$key  = $user ? get_password_reset_key( $user ) : new WP_Error( 'pgr_no_user', 'No user.' );
		if ( ! is_wp_error( $key ) ) {
			delete_user_meta( $uid, PGR_META_INVITE_TOKEN ); // single use
			wp_safe_redirect( network_site_url( 'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ), 'login' ) );
			exit;
		}
		$msg = 'We could not prepare your password link. Please try again in a minute or write to info@prospergenics.com.';
	}
	status_header( $ok ? 200 : 410 );
	add_filter( 'pre_get_document_title', function () {
		return 'Set up your account - ProsperGenics';
	} );
	add_action( 'wp_head', function () {
		echo '<meta name="robots" content="noindex,nofollow" />' . "\n";
	} );
	get_template_part( 'header' );
	echo '<main id="main" class="pg-inner"><section class="l-list"><div class="wrap" style="max-width:36rem;margin:6rem auto 4rem">';
	if ( $ok ) {
		$user = get_userdata( $uid );
		echo '<h1>Set up your account</h1><p>Hello ' . esc_html( $user->display_name ) . ', choose a password to manage your credit page on ProsperGenics. Nothing becomes public until we have looked at it.</p>';
		if ( '' !== $msg ) {
			echo '<p role="alert">' . esc_html( $msg ) . '</p>';
		}
		echo '<form method="post" action="' . esc_url( add_query_arg( array( 'u' => $uid, 't' => $token ), home_url( '/security-researchers/join/' ) ) ) . '">'
			. wp_nonce_field( 'pgr_join_' . $uid, '_pgr_join', true, false )
			. '<button class="btn btn-primary" type="submit">Choose my password</button></form>';
	} else {
		echo '<h1>This link no longer works</h1><p>The link is used up or has expired. Write to <a href="mailto:info@prospergenics.com">info@prospergenics.com</a> and we send a new one.</p>';
	}
	echo '</div></section></main>';
	get_template_part( 'footer' );
	exit;
}

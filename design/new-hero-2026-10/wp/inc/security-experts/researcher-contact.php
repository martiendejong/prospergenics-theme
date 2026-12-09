<?php
/**
 * Security researchers: the contact relay and the account invitation.
 *
 * CONTACT (only where staff switched it on, default OFF): a visitor writes on the researcher's page,
 * ProsperGenics relays the message to the address the researcher gave us, FROM info@prospergenics.com,
 * Reply-To = the visitor, with an explicit Bcc to the team (info@martiendejong.nl) so the introduction
 * is visible, and a row in the relay log table (SMTP sends leave no Sent copy). The researcher's address never leaves the server (not in HTML, JSON-LD or any JSON); the
 * visitor's address is only seen by the researcher and the team, and the form says so.
 * Store first, mail second (like every form on the site): the request is a private post before any mail.
 *
 * INVITATION (mode "account"): a mail with a single-use link (7 days) to the address we know. The link opens a
 * page with a button (so mail scanners do not use it up); the button creates a normal WordPress password-reset
 * key and sends the person to wp-login.php to choose a password. Setting the password also proves the address.
 */

defined( 'ABSPATH' ) || exit;

const PGR_RATE_PER_RESEARCHER_DAY = 10;
const PGR_RATE_PER_VISITOR_DAY    = 3;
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
function pgr_relay_message( $researcher_name, array $clean, $team_address ) {
	$vname   = pgr_header_text( $clean['name'] );
	$subject = 'Introduction via ProsperGenics: ' . ( '' !== $vname ? $vname : 'a visitor' );
	$body    = 'Hello ' . pgr_header_text( $researcher_name, 80 ) . ",\n\n"
		. "Someone read your credit page on ProsperGenics and would like to get in touch. ProsperGenics passes the message on; we do not know more than what is below.\n\n"
		. 'From: ' . $clean['name'] . ( '' !== $clean['company'] ? ' (' . $clean['company'] . ')' : '' ) . "\n"
		. 'Email: ' . $clean['email'] . "\n\n"
		. "Message:\n" . $clean['message'] . "\n\n"
		. "You can simply reply to this mail: your answer goes straight to the sender. You do not have to answer. If you do not want to be contacted through ProsperGenics, tell us at info@prospergenics.com and we switch the contact form off.\n\n"
		. "--\nSent by ProsperGenics on behalf of a visitor. A copy of this introduction went to the ProsperGenics team (Bcc).\n";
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
	$clean['type']      = '';
	$clean['timeframe'] = '';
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
	$id      = pgse_request_create( $e['user_id'], $clean, (bool) $reasons, $reasons );
	if ( ! is_wp_error( $id ) && ! $reasons ) {
		pgr_rate_check( $e['user_id'], $clean['email'], true );
		pgr_relay_request( $id ); // outcome recorded on the request; the visitor sees the same page either way
	}
	wp_safe_redirect( add_query_arg( 'pgse_sent', '1', $back ) . '#request' );
	exit;
}

/**
 * Relay one stored request. From = info@prospergenics.com (forced for this mail only); when the mail server
 * refuses that sender, the same mail goes out once more with the site's default sender, and that is recorded.
 *
 * @return array{sent:bool,from:string,team:bool,error:string}
 */
function pgr_relay_request( $request_id ) {
	$r    = pgse_request_get( $request_id );
	$uid  = $r ? (int) $r['expert'] : 0;
	$out  = array( 'sent' => false, 'from' => '', 'team' => false, 'error' => '', 'at' => gmdate( 'c' ) );
	$user = $uid ? get_userdata( $uid ) : null;
	if ( ! $r || ! $user || ! pgse_is_researcher( $uid ) || ! pgr_contact_active( $uid ) ) {
		$out['error'] = 'Contact is off or the request is unknown.';
		return $out;
	}
	$clean = array( 'name' => $r['name'], 'email' => $r['email'], 'company' => $r['company'], 'message' => $r['message'] );
	list( $subject, $body, $headers ) = pgr_relay_message( $user->display_name, $clean, pgr_team_copy_address() );
	$to   = pgr_known_email( $uid );
	$from = pgr_relay_from();
	$bcc  = pgr_team_copy_address();
	$res  = pgr_send_mail( $to, $subject, $body, 'pgr_relay', $uid, $headers, $from, 'ProsperGenics', $bcc );
	if ( is_wp_error( $res ) ) {
		$out['error'] = $res->get_error_message();
		$res          = pgr_send_mail( $to, $subject, $body, 'pgr_relay', $uid, $headers, '', '', $bcc );
		$out['from']  = is_wp_error( $res ) ? '' : 'default';
	} else {
		$out['from'] = $from;
	}
	$out['sent'] = ! is_wp_error( $res );
	$out['team'] = $out['sent']; // the team copy is the Bcc of the same message
	if ( is_wp_error( $res ) ) {
		$out['error'] .= ' / ' . $res->get_error_message();
	}
	update_post_meta( (int) $request_id, '_pgse_relay', wp_slash( wp_json_encode( $out ) ) );
	pgr_log_relay( array(
		'request_id' => (int) $request_id, 'researcher_id' => $uid, 'visitor_name' => $r['name'], 'visitor_email' => $r['email'], 'subject' => $subject, 'body' => $body,
		'to_masked' => pgr_mask_email( '' !== pgr_mail_sink() ? pgr_mail_sink() : $to ), 'bcc' => $bcc, 'from_used' => $out['from'], 'sent' => $out['sent'] ? 1 : 0, 'error' => $out['error'],
	) );
	return $out;
}

/* ───────────────────────── relay log (a "Sent" folder for the relay) ───────────────────────── */

const PGR_LOG_DB_VERSION = '1';

function pgr_log_table() {
	global $wpdb;
	return $wpdb->prefix . 'pgr_relay_log';
}

/** Create the table once (dbDelta). Safe to call on every request: a cheap option check. */
function pgr_log_install() {
	global $wpdb;
	if ( ! isset( $wpdb ) || get_option( 'pgr_relay_log_version' ) === PGR_LOG_DB_VERSION ) {
		return;
	}
	require_once ABSPATH . 'wp-admin/includes/upgrade.php';
	dbDelta( 'CREATE TABLE ' . pgr_log_table() . ' (
		id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
		created_gmt datetime NOT NULL,
		request_id bigint(20) unsigned NOT NULL DEFAULT 0,
		researcher_id bigint(20) unsigned NOT NULL DEFAULT 0,
		visitor_name varchar(120) NOT NULL DEFAULT \'\',
		visitor_email varchar(190) NOT NULL DEFAULT \'\',
		subject varchar(255) NOT NULL DEFAULT \'\',
		body text NOT NULL,
		to_masked varchar(190) NOT NULL DEFAULT \'\',
		bcc varchar(190) NOT NULL DEFAULT \'\',
		from_used varchar(190) NOT NULL DEFAULT \'\',
		sent tinyint(1) NOT NULL DEFAULT 0,
		error text NOT NULL,
		PRIMARY KEY  (id)
	) ' . $wpdb->get_charset_collate() . ';' );
	update_option( 'pgr_relay_log_version', PGR_LOG_DB_VERSION, false );
}
add_action( 'init', 'pgr_log_install' );

/** One row per relayed message: what was sent, from which address, to whom (masked), and whether the server accepted it. */
function pgr_log_relay( array $row ) {
	global $wpdb;
	if ( ! isset( $wpdb ) ) {
		return false;
	}
	pgr_log_install();
	$ok = $wpdb->insert( pgr_log_table(), array(
		'created_gmt' => gmdate( 'Y-m-d H:i:s' ), 'request_id' => $row['request_id'], 'researcher_id' => $row['researcher_id'],
		'visitor_name' => mb_substr( $row['visitor_name'], 0, 120 ), 'visitor_email' => mb_substr( $row['visitor_email'], 0, 190 ),
		'subject' => mb_substr( $row['subject'], 0, 255 ), 'body' => $row['body'], 'to_masked' => $row['to_masked'], 'bcc' => $row['bcc'],
		'from_used' => $row['from_used'], 'sent' => $row['sent'], 'error' => (string) $row['error'],
	) );
	if ( false === $ok ) {
		error_log( '[prospergenics] relay log insert failed: ' . $wpdb->last_error ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions
	}
	return false !== $ok;
}

/** The last relayed messages for the staff overview (from the log table; no message text). */
function pgr_recent_relays( $limit = 20 ) {
	global $wpdb;
	if ( ! isset( $wpdb ) ) {
		return array();
	}
	pgr_log_install();
	$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT id, created_gmt, researcher_id, visitor_name, to_masked, bcc, from_used, sent, error FROM ' . pgr_log_table() . ' ORDER BY id DESC LIMIT %d', (int) $limit ), ARRAY_A ); // phpcs:ignore WordPress.DB
	return is_array( $rows ) ? $rows : array();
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

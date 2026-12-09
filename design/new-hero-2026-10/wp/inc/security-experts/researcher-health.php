<?php
/**
 * Security researchers: mail delivery health check.
 *
 * The contact relay depends on the mail server accepting info@prospergenics.com as sender (the site logs in as
 * noreply@ over SMTP). Once a day a small test mail goes out the same way the relay does (same From override,
 * same fallback) to a test inbox, and the outcome is stored (option pgr_mail_health, newest first, 50 entries).
 *
 *   GET  /wp-json/prospergenics/v1/security/mail-health   status + log (needs edit_users: a cookie session or an application password)
 *   POST /wp-json/prospergenics/v1/security/mail-health   run it now
 *   do_action( 'pgr_mail_health_result', $entry )         hook for the monitoring tooling
 *
 * "ok" means the SMTP server ACCEPTED the message from that sender; delivery to the inbox can be confirmed by a
 * tool that looks for the token (entry['token']) in the test inbox. Status is "stale" when the last run is older than 36 hours.
 */

defined( 'ABSPATH' ) || exit;

const PGR_HEALTH_OPTION = 'pgr_mail_health';
const PGR_HEALTH_HOOK   = 'pgr_mail_health_cron';

/** The test inbox: PGR_HEALTH_TO / filter pgr_health_to, default the team copy address. */
function pgr_health_to() {
	$to = defined( 'PGR_HEALTH_TO' ) ? (string) PGR_HEALTH_TO : pgr_team_copy_address();
	$to = (string) apply_filters( 'pgr_health_to', $to );
	return is_email( $to ) ? $to : pgr_team_copy_address();
}

/** Newest first. */
function pgr_health_log() {
	$log = get_option( PGR_HEALTH_OPTION, array() );
	return is_array( $log ) ? $log : array();
}

/** Send one test mail the way the relay does. Returns the log entry. */
function pgr_health_run() {
	$token = 'h' . bin2hex( random_bytes( 4 ) );
	$from  = pgr_relay_from();
	$entry = array( 'time' => gmdate( 'c' ), 'ok' => false, 'from' => '', 'token' => $token, 'error' => '', 'to' => pgr_mask_email( pgr_health_to() ) );
	$subj  = '[mail-health] relay sender check ' . $token;
	$body  = "Automatic check from " . home_url( '/' ) . ".\nThis mail is sent from " . $from . " exactly like a relayed introduction. If you read it, delivery works.\nToken: " . $token . "\n";
	$res   = pgr_send_mail( pgr_health_to(), $subj, $body, 'pgr_health', 0, array(), $from, 'ProsperGenics' );
	if ( is_wp_error( $res ) ) {
		$entry['error'] = $res->get_error_message();
		$res            = pgr_send_mail( pgr_health_to(), $subj . ' (default sender)', $body, 'pgr_health', 0 );
		$entry['from']  = is_wp_error( $res ) ? '' : 'default';
		if ( is_wp_error( $res ) ) {
			$entry['error'] .= ' / ' . $res->get_error_message();
		}
	} else {
		$entry['from'] = $from;
	}
	// ok = accepted from the intended sender. A fallback means info@ was refused: recorded as not ok.
	$entry['ok'] = ! is_wp_error( $res ) && $entry['from'] === $from;
	update_option( PGR_HEALTH_OPTION, array_slice( array_merge( array( $entry ), pgr_health_log() ), 0, 50 ), false );
	do_action( 'pgr_mail_health_result', $entry );
	return $entry;
}

/** 'ok' | 'failing' | 'stale' | 'never'. */
function pgr_health_status( array $log, $now ) {
	if ( ! $log ) {
		return 'never';
	}
	if ( $now - strtotime( $log[0]['time'] ) > 36 * HOUR_IN_SECONDS ) {
		return 'stale';
	}
	return $log[0]['ok'] ? 'ok' : 'failing';
}

add_action( 'init', function () {
	if ( ! wp_next_scheduled( PGR_HEALTH_HOOK ) ) {
		wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', PGR_HEALTH_HOOK );
	}
} );
add_action( PGR_HEALTH_HOOK, 'pgr_health_run' );

add_action( 'rest_api_init', function () {
	register_rest_route( PGSE_REST_NS, '/mail-health', array(
		array( 'methods' => 'GET', 'permission_callback' => function () { return current_user_can( 'edit_users' ); }, 'callback' => function () {
			$log = pgr_health_log();
			return new WP_REST_Response( array( 'status' => pgr_health_status( $log, time() ), 'relay_from' => pgr_relay_from(), 'test_inbox' => pgr_mask_email( pgr_health_to() ), 'log' => array_slice( $log, 0, 20 ) ), 200 );
		} ),
		array( 'methods' => 'POST', 'permission_callback' => function () { return current_user_can( 'edit_users' ); }, 'callback' => function () {
			return new WP_REST_Response( pgr_health_run(), 200 );
		} ),
	) );
} );

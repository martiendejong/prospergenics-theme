<?php
/**
 * Security experts: personal MCP access tokens.
 *
 * A token lets an expert's AI agent manage THIS expert's security profile and requests through
 * the MCP endpoint, and nothing else (it is not a WordPress credential: it is not accepted by
 * the REST API, wp-admin or wp-login). Only a hash is stored; the plain token is shown once.
 */

defined( 'ABSPATH' ) || exit;

const PGSE_TOKEN_META = '_pgse_token';
const PGSE_TOKEN_MAX  = 5;

/** Create a token. Returns [ id, plain token ] or WP_Error. */
function pgse_token_create( $user_id, $name = '' ) {
	if ( count( pgse_token_list( $user_id ) ) >= PGSE_TOKEN_MAX ) {
		return new WP_Error( 'pgse_token_limit', 'You can have at most ' . PGSE_TOKEN_MAX . ' connections. Revoke one first.', array( 'status' => 409 ) );
	}
	$plain = 'pgse_' . bin2hex( random_bytes( 24 ) );
	$id    = substr( bin2hex( random_bytes( 6 ) ), 0, 10 );
	add_user_meta( (int) $user_id, PGSE_TOKEN_META, wp_slash( wp_json_encode( array(
		'id'   => $id,
		'name' => pgse_line( '' !== $name ? $name : 'AI agent', 40 ),
		'hash' => hash( 'sha256', $plain ),
		'created'   => gmdate( 'c' ),
		'last_used' => '',
	) ) ) );
	return array( $id, $plain );
}

/** The user's connections (never includes the hash). */
function pgse_token_list( $user_id ) {
	$out = array();
	foreach ( get_user_meta( (int) $user_id, PGSE_TOKEN_META, false ) as $raw ) {
		$t = json_decode( (string) $raw, true );
		if ( is_array( $t ) && isset( $t['id'] ) ) {
			$out[] = array( 'id' => $t['id'], 'name' => $t['name'], 'created' => $t['created'], 'last_used' => $t['last_used'] );
		}
	}
	return $out;
}

/** Revoke one connection. */
function pgse_token_revoke( $user_id, $token_id ) {
	foreach ( get_user_meta( (int) $user_id, PGSE_TOKEN_META, false ) as $raw ) {
		$t = json_decode( (string) $raw, true );
		if ( is_array( $t ) && isset( $t['id'] ) && hash_equals( (string) $t['id'], (string) $token_id ) ) {
			return delete_user_meta( (int) $user_id, PGSE_TOKEN_META, $raw );
		}
	}
	return false;
}

/** The user id a plain token belongs to, or 0. Failed guesses are rate limited per IP. */
function pgse_token_user( $plain ) {
	if ( ! is_string( $plain ) || ! preg_match( '/^pgse_[0-9a-f]{48}$/', $plain ) ) {
		pgse_token_note_failure();
		return 0;
	}
	if ( pgse_token_blocked() ) {
		return 0;
	}
	$hash  = hash( 'sha256', $plain );
	$users = get_users( array(
		'meta_key' => PGSE_TOKEN_META, 'meta_value' => '"hash":"' . $hash . '"', 'meta_compare' => 'LIKE', 'number' => 1, 'fields' => 'ID',
	) );
	foreach ( $users as $uid ) {
		foreach ( get_user_meta( (int) $uid, PGSE_TOKEN_META, false ) as $raw ) {
			$t = json_decode( (string) $raw, true );
			if ( is_array( $t ) && isset( $t['hash'] ) && hash_equals( $t['hash'], $hash ) ) {
				if ( empty( $t['last_used'] ) || strtotime( $t['last_used'] ) < time() - HOUR_IN_SECONDS ) {
					$t['last_used'] = gmdate( 'c' );
					update_user_meta( (int) $uid, PGSE_TOKEN_META, wp_slash( wp_json_encode( $t ) ), $raw );
				}
				return (int) $uid;
			}
		}
	}
	pgse_token_note_failure();
	return 0;
}

function pgse_token_fail_key() {
	return 'pgse_tokfail_' . md5( function_exists( 'prospergenics_client_ip' ) ? prospergenics_client_ip() : 'x' );
}
function pgse_token_note_failure() {
	set_transient( pgse_token_fail_key(), (int) get_transient( pgse_token_fail_key() ) + 1, 10 * MINUTE_IN_SECONDS );
}
function pgse_token_blocked() {
	return (int) get_transient( pgse_token_fail_key() ) >= 20;
}

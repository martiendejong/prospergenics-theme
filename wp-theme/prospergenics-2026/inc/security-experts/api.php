<?php
/**
 * Security experts: the service layer shared by the REST endpoints (editor) and the MCP tools
 * (AI agents). Every function takes the acting user id (always the expert themselves) and
 * returns an array or a WP_Error.
 */

defined( 'ABSPATH' ) || exit;

function pgse_api_get_profile( $uid ) {
	$profile = pgse_get_profile( $uid );
	return array(
		'profile'      => $profile,
		'status'       => pgse_status( $uid ),
		'new_requests' => pgse_request_new_count( $uid ),
		'missing'      => pgse_missing_for_review( $profile ),
		'public_url'   => home_url( '/experts/' . pgse_slug_for_user( $uid ) . '/' ),
		'verified'     => pgse_verified( $uid ),
	);
}

function pgse_api_update_profile( $uid, array $changes ) {
	list( , $errors ) = pgse_save_profile( $uid, $changes );
	if ( $errors ) {
		return new WP_Error( 'pgse_invalid', 'Some fields are not valid.', array( 'status' => 400, 'errors' => $errors ) );
	}
	return pgse_api_get_profile( $uid );
}

function pgse_api_submit( $uid ) {
	if ( ! pgse_has_profile( $uid ) ) {
		return new WP_Error( 'pgse_incomplete', 'Fill in your profile first.', array( 'status' => 422, 'missing' => pgse_missing_for_review( pgse_empty_profile() ) ) );
	}
	$missing = pgse_submit_for_review( $uid );
	if ( $missing ) {
		return new WP_Error( 'pgse_incomplete', 'The profile is not complete yet.', array( 'status' => 422, 'missing' => $missing ) );
	}
	return array( 'status' => pgse_status( $uid ) );
}

function pgse_api_unpublish( $uid ) {
	pgse_unpublish( $uid );
	return array( 'status' => pgse_status( $uid ) );
}

function pgse_api_requests( $uid, $status = '' ) {
	$status = in_array( $status, PGSE_REQUEST_STATUSES, true ) ? $status : '';
	return array( 'requests' => pgse_request_list( $uid, $status ) );
}

function pgse_api_request( $uid, $id ) {
	$r = pgse_request_get( (int) $id, $uid );
	return $r && ! $r['spam'] ? array( 'request' => $r ) : new WP_Error( 'pgse_not_found', 'Request not found.', array( 'status' => 404 ) );
}

function pgse_api_respond( $uid, $id, $status, $message = '' ) {
	$res = pgse_request_respond( (int) $id, $uid, (string) $status, (string) $message );
	return is_wp_error( $res ) ? $res : array( 'ok' => true );
}

/** Connection management (editor only). */
function pgse_api_connect_create( $uid, $name = '' ) {
	$res = pgse_token_create( $uid, $name );
	if ( is_wp_error( $res ) ) {
		return $res;
	}
	list( $id, $plain ) = $res;
	$url = rest_url( 'prospergenics/v1/security/mcp' );
	return array(
		'id' => $id, 'mcp_url' => $url, 'token' => $plain,
		'claude_command' => 'claude mcp add --transport http prospergenics-security ' . $url . ' --header "Authorization: Bearer ' . $plain . '"',
		'json_config'    => array( 'mcpServers' => array( 'prospergenics-security' => array( 'type' => 'http', 'url' => $url, 'headers' => array( 'Authorization' => 'Bearer ' . $plain ) ) ) ),
	);
}

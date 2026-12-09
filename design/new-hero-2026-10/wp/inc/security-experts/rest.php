<?php
/**
 * Security experts: REST API for the editor (cookie + X-WP-Nonce, namespace prospergenics/v1/security).
 * The MCP endpoint (mcp.php) lives in the same namespace but authenticates with a personal token.
 *
 *   GET|PUT   /profile            own profile (PUT = partial)
 *   POST      /submit             send for review
 *   POST      /unpublish          take offline
 *   GET       /requests           ?status=new|accepted|declined|closed
 *   GET       /requests/{id}
 *   POST      /requests/{id}/respond   {status, message?}
 *   GET|POST  /connect            list / create an AI-agent connection (token shown once)
 *   DELETE    /connect/{id}       revoke
 */

defined( 'ABSPATH' ) || exit;

const PGSE_REST_NS = 'prospergenics/v1/security';

function pgse_rest_can() {
	if ( ! is_user_logged_in() ) {
		return new WP_Error( 'rest_forbidden', 'Log in first.', array( 'status' => 401 ) );
	}
	return current_user_can( 'read' );
}

/** Turn a service result into a REST response (WP_Error keeps its extra data at the top level). */
function pgse_rest_out( $res ) {
	if ( is_wp_error( $res ) ) {
		$d = (array) $res->get_error_data();
		return new WP_REST_Response( array( 'code' => $res->get_error_code(), 'message' => $res->get_error_message(), 'data' => $d ), isset( $d['status'] ) ? (int) $d['status'] : 400 );
	}
	return new WP_REST_Response( $res, 200 );
}

add_action( 'rest_api_init', function () {
	$uid = function () { return get_current_user_id(); };
	$ns  = PGSE_REST_NS;
	$can = 'pgse_rest_can';

	register_rest_route( $ns, '/profile', array(
		array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => function () use ( $uid ) { return pgse_rest_out( pgse_api_get_profile( $uid() ) ); } ),
		array( 'methods' => 'PUT,POST,PATCH', 'permission_callback' => $can, 'callback' => function ( WP_REST_Request $r ) use ( $uid ) {
			$body = $r->get_json_params();
			return pgse_rest_out( pgse_api_update_profile( $uid(), is_array( $body ) ? $body : array() ) );
		} ),
	) );
	register_rest_route( $ns, '/submit', array( 'methods' => 'POST', 'permission_callback' => $can, 'callback' => function () use ( $uid ) { return pgse_rest_out( pgse_api_submit( $uid() ) ); } ) );
	register_rest_route( $ns, '/unpublish', array( 'methods' => 'POST', 'permission_callback' => $can, 'callback' => function () use ( $uid ) { return pgse_rest_out( pgse_api_unpublish( $uid() ) ); } ) );
	register_rest_route( $ns, '/requests', array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => function ( WP_REST_Request $r ) use ( $uid ) {
		return pgse_rest_out( pgse_api_requests( $uid(), (string) $r->get_param( 'status' ) ) );
	} ) );
	register_rest_route( $ns, '/requests/(?P<id>\d+)', array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => function ( WP_REST_Request $r ) use ( $uid ) {
		return pgse_rest_out( pgse_api_request( $uid(), (int) $r['id'] ) );
	} ) );
	register_rest_route( $ns, '/requests/(?P<id>\d+)/respond', array( 'methods' => 'POST', 'permission_callback' => $can, 'callback' => function ( WP_REST_Request $r ) use ( $uid ) {
		$b = (array) $r->get_json_params();
		return pgse_rest_out( pgse_api_respond( $uid(), (int) $r['id'], isset( $b['status'] ) ? $b['status'] : '', isset( $b['message'] ) ? $b['message'] : '' ) );
	} ) );
	register_rest_route( $ns, '/connect', array(
		array( 'methods' => 'GET', 'permission_callback' => $can, 'callback' => function () use ( $uid ) { return pgse_rest_out( array( 'connections' => pgse_token_list( $uid() ) ) ); } ),
		array( 'methods' => 'POST', 'permission_callback' => $can, 'callback' => function ( WP_REST_Request $r ) use ( $uid ) {
			$b = (array) $r->get_json_params();
			return pgse_rest_out( pgse_api_connect_create( $uid(), isset( $b['name'] ) ? (string) $b['name'] : '' ) );
		} ),
	) );
	register_rest_route( $ns, '/connect/(?P<id>[0-9a-f]{10})', array( 'methods' => 'DELETE', 'permission_callback' => $can, 'callback' => function ( WP_REST_Request $r ) use ( $uid ) {
		return pgse_token_revoke( $uid(), (string) $r['id'] ) ? pgse_rest_out( array( 'ok' => true ) ) : pgse_rest_out( new WP_Error( 'pgse_not_found', 'Connection not found.', array( 'status' => 404 ) ) );
	} ) );
} );

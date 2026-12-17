<?php
/**
 * Security experts: routes and handlers.
 *
 *   /experts/{slug}/            public profile (served from pg-expert-profile.php via pgse_serve_profile)
 *   /experts/category/security/ the collection (the generic category page)
 *   /profile/security/          the logged-in editor (pg-security-editor.php)
 *   POST admin-post.php?action=pgse_request   engagement request from a visitor
 */

defined( 'ABSPATH' ) || exit;

const PGSE_REWRITE_VERSION = '1';

add_action( 'init', function () {
	add_rewrite_rule( '^profile/security/?$', 'index.php?pg_profile_page=security', 'top' );
	if ( get_option( '_pgse_rewrite_version' ) !== PGSE_REWRITE_VERSION ) {
		flush_rewrite_rules( false );
		update_option( '_pgse_rewrite_version', PGSE_REWRITE_VERSION );
	}
} );

/** Serve the editor (priority 9: before the profiles track at 10, like the generic expert form). */
add_action( 'template_redirect', function () {
	if ( 'security' !== (string) get_query_var( 'pg_profile_page' ) ) {
		return;
	}
	if ( ! is_user_logged_in() ) {
		wp_safe_redirect( wp_login_url( home_url( '/profile/security/' ) ) );
		exit;
	}
	global $wp_query;
	$wp_query->is_home = false;
	$wp_query->is_404  = false;
	status_header( 200 );
	nocache_headers();
	include get_template_directory() . '/pg-security-editor.php';
	exit;
}, 9 );

/**
 * Serve the public profile when the expert has a security profile. Returns true when it did the
 * output (the caller then exits); false lets the generic profile render.
 */
function pgse_serve_profile( array $expert ) {
	$e = pgse_public( $expert['slug'] );
	if ( ! $e || 'researcher' === $e['kind'] ) { // researchers live under /security-researchers/, never under /experts/
		return false;
	}
	pgse_output_profile( $e );
	return true;
}

/** Output the whole public page of a security profile (expert or researcher). */
function pgse_output_profile( array $e ) {
	$res   = 'researcher' === $e['kind'];
	$state = array();
	if ( isset( $_GET['pgse_sent'] ) ) {
		$state['sent']        = true;
		$state['sent_status'] = 'failed' === (string) $_GET['pgse_sent'] ? 'failed' : 'ok'; // researchers: handed to the mail server, or not
	} elseif ( isset( $_GET['pgse_err'] ) && preg_match( '/^[0-9a-f]{16}$/', (string) $_GET['pgse_err'] ) ) {
		$saved = get_transient( 'pgse_form_' . $_GET['pgse_err'] );
		if ( is_array( $saved ) ) {
			$state = $saved;
		}
	}
	add_filter( 'pre_get_document_title', function () use ( $e, $res ) {
		return $e['name'] . ( $res ? ' · Security researcher · ProsperGenics' : ' · Security expert · ProsperGenics' );
	} );
	add_filter( 'prospergenics_2026_route_meta', function () use ( $e, $res ) {
		return array(
			'title'       => $e['name'] . ( $res ? ' · Security researcher · ProsperGenics' : ' · Security expert · ProsperGenics' ),
			'description' => trim( $e['name'] . ( '' !== (string) $e['headline'] ? ', ' . $e['headline'] : '' ) . '. ' . $e['story'] ),
			'path'        => ( $res ? '/security-researchers/' : '/experts/' ) . $e['slug'] . '/',
		);
	} );
	add_action( 'wp_head', function () use ( $e ) {
		if ( ! empty( $e['example'] ) ) {
			echo '<meta name="robots" content="noindex" />' . "
";
		}
		echo '<link rel="stylesheet" href="' . esc_url( get_template_directory_uri() . '/assets/security-expert.css?ver=' . filemtime( get_template_directory() . '/assets/security-expert.css' ) ) . '" />' . "
";
		echo '<script type="application/ld+json">' . wp_json_encode( pgse_jsonld( $e ), JSON_UNESCAPED_SLASHES ) . '</script>' . "
";
	} );
	get_template_part( 'header' );
	echo '<main id="main" class="pg-inner">' . pgse_profile_html( $e, $state ) . '</main>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
	get_template_part( 'footer' );
}

/* ───────────── engagement request from a visitor ───────────── */

function pgse_handle_request_post() {
	$expert_id = isset( $_POST['expert'] ) ? (int) $_POST['expert'] : 0;
	$slug      = $expert_id ? pgse_slug_for_user( $expert_id ) : '';
	$e         = $slug ? pgse_public( $slug ) : null;
	if ( ! $e ) {
		wp_die( 'This expert is not available.', '', array( 'response' => 404 ) );
	}
	$back = $e['url'];
	if ( 'researcher' === $e['kind'] ) {
		pgr_handle_contact_post( $e ); // the relay (researcher-contact.php): ends in a redirect
	}
	if ( ! isset( $_POST['_pgse_nonce'] ) || ! wp_verify_nonce( wp_unslash( $_POST['_pgse_nonce'] ), 'pgse_request' ) ) {
		wp_die( 'Security check failed. Please go back and try again.', '', array( 'response' => 403 ) );
	}
	$post = wp_unslash( $_POST );
	list( $clean, $errors ) = pgse_sanitize_request( $post );
	if ( empty( $e['accepting'] ) ) {
		$errors['expert'] = 'This expert is not taking new requests right now.';
	}
	if ( $errors ) {
		$tok = bin2hex( random_bytes( 8 ) );
		set_transient( 'pgse_form_' . $tok, array( 'errors' => array_values( $errors ), 'old' => $clean ), 10 * MINUTE_IN_SECONDS );
		wp_safe_redirect( add_query_arg( 'pgse_err', $tok, $back ) . '#request' );
		exit;
	}
	$reasons = prospergenics_spam_reasons( $clean['message'], $post );
	$id      = pgse_request_create( $expert_id, $clean, (bool) $reasons, $reasons );
	if ( ! is_wp_error( $id ) && ! $reasons ) {
		pgse_request_notify_expert( $id ); // failures are logged by the mail helper; the request is stored either way
	}
	// A flagged request looks the same to the sender (no signal for bots).
	wp_safe_redirect( add_query_arg( 'pgse_sent', '1', $back ) . '#request' );
	exit;
}
add_action( 'admin_post_nopriv_pgse_request', 'pgse_handle_request_post' );
add_action( 'admin_post_pgse_request', 'pgse_handle_request_post' );

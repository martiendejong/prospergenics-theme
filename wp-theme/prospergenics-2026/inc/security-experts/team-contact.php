<?php
/**
 * Team members: the contact form on /people/<slug>/ (same relay as the security researchers).
 *
 * The team pages are static files, so the form is drawn by a small script (people/team-contact.js) that asks this endpoint
 * whether the form is ON for that person. Everything private stays on the server:
 *  - the person's address is stored on a placeholder WordPress user (login pgt-<slug>, user meta _pgr_known_email, like a researcher)
 *    and is never in HTML, JSON, the repo or a REST response;
 *  - the flag is per person, default OFF; staff switch it on in wp-admin (Users > Team contact), after the person said yes;
 *  - a message goes through pgr_relay_submit(): written to the relay table first, mailed FROM info@prospergenics.com to that person only
 *    (Reply-To = the visitor), wiped as soon as the mail server accepted it (failed ones are kept 30 days for staff);
 *  - same limits and the same shared guard as the researchers: honeypot, minimum fill time (signed timestamp), rate limits per
 *    person (10 a day), per sender address (1 a day), per IP and 30 an hour in total, and the 'pgr_contact_guard' filter.
 *
 * REST: GET  /wp-json/pg/v1/team-contact/<slug>   -> { enabled, name, time, token, hp, fields }   (no address)
 *       POST /wp-json/pg/v1/team-contact/<slug>   -> { ok, status } | { errors } | { flagged }
 */

defined( 'ABSPATH' ) || exit;

const PGT_META_SLUG = '_pgt_slug';
const PGT_REST_NS   = 'pg/v1';

/* ───────────────────────── people ───────────────────────── */

/** slug => name for everybody who has a team page (inc/people.json). Filterable (tests). */
function pgt_people() {
	static $cache = null;
	if ( null === $cache ) {
		$cache = array();
		$f     = __DIR__ . '/../people.json';
		$j     = is_readable( $f ) ? json_decode( (string) file_get_contents( $f ), true ) : null;
		foreach ( is_array( $j ) && isset( $j['people'] ) ? $j['people'] : array() as $slug => $p ) {
			if ( is_array( $p ) && ! empty( $p['name'] ) ) {
				$cache[ (string) $slug ] = (string) $p['name'];
			}
		}
	}
	return (array) apply_filters( 'pgt_people', $cache );
}

function pgt_slug_valid( $slug ) {
	return is_string( $slug ) && (bool) preg_match( '/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slug ) && strlen( $slug ) <= 40;
}

/** The people who have a team page: [ 'slug' => ..., 'name' => ... ] or null. */
function pgt_person( $slug ) {
	$slug   = strtolower( (string) $slug );
	$people = pgt_people();
	return pgt_slug_valid( $slug ) && isset( $people[ $slug ] ) ? array( 'slug' => $slug, 'name' => $people[ $slug ] ) : null;
}

/* ───────────────────────── the recipient (a placeholder user, like a researcher) ───────────────────────── */

function pgt_user_id( $slug ) {
	if ( ! pgt_slug_valid( (string) $slug ) ) {
		return 0;
	}
	$ids = get_users( array( 'meta_key' => PGT_META_SLUG, 'meta_value' => (string) $slug, 'number' => 1, 'fields' => 'ids' ) );
	return $ids ? (int) $ids[0] : 0;
}

function pgt_is_team_user( $user_id ) {
	return '' !== (string) get_user_meta( (int) $user_id, PGT_META_SLUG, true );
}

/** The form is shown AND usable: this is a team user, staff switched it on, and there is an address to relay to. */
function pgt_contact_active( $user_id ) {
	return pgt_is_team_user( $user_id ) && function_exists( 'pgr_contact_active' ) && pgr_contact_active( $user_id );
}

/**
 * Staff: set the contact form of one team member. Creates the placeholder user on first use.
 * An empty $email keeps the stored address; turning it on needs an address.
 *
 * @return array{0:bool,1:string,2:int} ok, message, user id
 */
function pgt_set_contact( $slug, $email, $enabled ) {
	$person = pgt_person( $slug );
	if ( ! $person ) {
		return array( false, 'Unknown person (no team page with this slug).', 0 );
	}
	$slug  = $person['slug'];
	$email = strtolower( trim( (string) $email ) );
	if ( '' !== $email && ! is_email( $email ) ) {
		return array( false, 'That is not a valid email address.', 0 );
	}
	$uid = pgt_user_id( $slug );
	if ( ! $uid ) {
		if ( ! $enabled && '' === $email ) {
			return array( true, 'Nothing to change (contact is off).', 0 );
		}
		$created = pgr_without_mail( function () use ( $slug, $person ) {
			return wp_insert_user( array(
				'user_login'           => 'pgt-' . $slug,
				'user_pass'            => wp_generate_password( 40, true, true ),
				'user_email'           => 'pgt-' . $slug . '@researchers.invalid',
				'display_name'         => $person['name'],
				'nickname'             => $person['name'],
				'role'                 => 'subscriber',
				'show_admin_bar_front' => 'false',
			) );
		} );
		if ( is_wp_error( $created ) ) {
			return array( false, $created->get_error_message(), 0 );
		}
		$uid = (int) $created;
		update_user_meta( $uid, PGT_META_SLUG, $slug );
	}
	$have = function_exists( 'pgr_known_email' ) ? pgr_known_email( $uid ) : '';
	if ( $enabled && '' === $email && '' === $have ) {
		return array( false, 'Switching the form on needs the person\'s own address.', $uid );
	}
	if ( '' !== $email ) {
		update_user_meta( $uid, PGR_META_EMAIL, $email );
	}
	update_user_meta( $uid, PGR_META_CONTACT, $enabled ? '1' : '0' );
	return array( true, $enabled ? 'Contact form is on.' : 'Contact form is off.', $uid );
}

/* ───────────────────────── REST: form state and the post ───────────────────────── */

/** What the page script needs. Never the address. */
function pgt_form_state( $slug ) {
	$person = pgt_person( $slug );
	$uid    = $person ? pgt_user_id( $person['slug'] ) : 0;
	if ( ! $person || ! $uid || ! pgt_contact_active( $uid ) ) {
		return array( 'enabled' => false );
	}
	$time = time();
	return array(
		'enabled' => true,
		'name'    => $person['name'],
		'time'    => $time,
		'token'   => wp_hash( (string) $time ),
		'hp'      => PROSPERGENICS_HONEYPOT_FIELD,
		'fields'  => (array) apply_filters( 'pgt_form_extra_fields', array(), $person['slug'] ), // hidden fields a shared guard wants in the form
	);
}

/**
 * The visitor's post. Returns [ http status, body ]. Same order as pgr_handle_contact_post(): sanitize, rate limits, shared guard,
 * spam reasons (silent: a bot sees "ok"), relay.
 *
 * @param array $post Raw fields: name, email, company, message, consent, honeypot, pg_form_time, pg_form_token, pgr_confirm_send.
 */
function pgt_process_post( $slug, array $post ) {
	$person = pgt_person( $slug );
	$uid    = $person ? pgt_user_id( $person['slug'] ) : 0;
	if ( ! $person || ! $uid || ! pgt_contact_active( $uid ) ) {
		return array( 404, array( 'error' => 'This page does not take messages.' ) );
	}
	unset( $post['type'], $post['timeframe'] );
	list( $clean, $errors ) = pgse_sanitize_request( $post, 'researcher' );
	if ( ! $errors ) {
		$limit = pgr_rate_check( $uid, $clean['email'] );
		if ( '' !== $limit ) {
			$errors['limit'] = $limit;
		}
	}
	if ( $errors ) {
		return array( 422, array( 'errors' => array_values( $errors ) ) );
	}
	$e       = array( 'user_id' => $uid, 'slug' => $person['slug'], 'name' => $person['name'], 'kind' => 'team', 'url' => home_url( '/people/' . $person['slug'] . '/' ), 'contact' => true );
	$verdict = (array) apply_filters( 'pgr_contact_guard', array( 'needs_confirmation' => false, 'notice' => '' ), $clean, $post, $e );
	if ( ! empty( $verdict['needs_confirmation'] ) && empty( $post['pgr_confirm_send'] ) ) {
		return array( 409, array( 'flagged' => '' !== (string) $verdict['notice'] ? (string) $verdict['notice'] : 'This message was categorized as spam.' ) );
	}
	$reasons = prospergenics_spam_reasons( $clean['message'], $post );
	if ( ! $reasons ) {
		pgr_rate_check( $uid, $clean['email'], true );
	}
	$out = pgr_relay_submit( $clean, $uid, $reasons );
	return array( 200, array( 'ok' => true, 'status' => 'failed' === $out['status'] ? 'failed' : 'ok' ) ); // a flagged message looks the same as a delivered one
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'rest_api_init', function () {
		register_rest_route( PGT_REST_NS, '/team-contact/(?P<slug>[a-z0-9-]+)', array(
			array(
				'methods'             => 'GET',
				'permission_callback' => '__return_true',
				'callback'            => function ( $req ) {
					$res = rest_ensure_response( pgt_form_state( (string) $req['slug'] ) );
					$res->header( 'Cache-Control', 'no-store' );
					return $res;
				},
			),
			array(
				'methods'             => 'POST',
				'permission_callback' => '__return_true',
				'callback'            => function ( $req ) {
					$p = $req->get_json_params();
					$p = is_array( $p ) ? $p : $req->get_body_params();
					list( $code, $body ) = pgt_process_post( (string) $req['slug'], is_array( $p ) ? $p : array() );
					$res = new WP_REST_Response( $body, $code );
					$res->header( 'Cache-Control', 'no-store' );
					return $res;
				},
			),
		) );
	} );
}

/* ───────────────────────── wp-admin: Users > Team contact ───────────────────────── */

/** Rows for the admin table: slug, name, flag, masked address (never the address itself). */
function pgt_admin_rows() {
	$rows = array();
	foreach ( pgt_people() as $slug => $name ) {
		$uid    = pgt_user_id( $slug );
		$rows[] = array(
			'slug'    => $slug,
			'name'    => $name,
			'on'      => $uid && pgt_contact_enabled_flag( $uid ),
			'address' => $uid && '' !== pgr_known_email( $uid ) ? pgr_mask_email( pgr_known_email( $uid ) ) : '',
		);
	}
	return $rows;
}

function pgt_contact_enabled_flag( $uid ) {
	return function_exists( 'pgr_contact_enabled' ) && pgr_contact_enabled( $uid );
}

function pgt_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( 'No access.' );
	}
	$msg = '';
	if ( isset( $_POST['pgt_save'] ) && check_admin_referer( 'pgt_team_contact' ) ) {
		$post = wp_unslash( $_POST );
		foreach ( pgt_people() as $slug => $name ) {
			$on    = ! empty( $post['pgt_on'][ $slug ] );
			$email = isset( $post['pgt_email'][ $slug ] ) ? (string) $post['pgt_email'][ $slug ] : '';
			if ( $on || '' !== trim( $email ) || pgt_user_id( $slug ) ) {
				list( $ok, $m ) = pgt_set_contact( $slug, $email, $on );
				if ( ! $ok ) {
					$msg .= esc_html( $name . ': ' . $m ) . '<br />';
				}
			}
		}
		$msg = '' === $msg ? 'Saved.' : $msg;
	}
	echo '<div class="wrap"><h1>Team contact forms</h1><p>A form is shown on a person\'s page only when it is switched on here AND we have their own address. Switch it on only after the person said yes. The address is never shown on the site; leave the field empty to keep the stored address.</p>';
	if ( '' !== $msg ) {
		echo '<div class="notice notice-info"><p>' . wp_kses_post( $msg ) . '</p></div>';
	}
	echo '<form method="post">';
	wp_nonce_field( 'pgt_team_contact' );
	echo '<table class="widefat striped"><thead><tr><th>Person</th><th>Form on</th><th>Stored address</th><th>New address</th></tr></thead><tbody>';
	foreach ( pgt_admin_rows() as $r ) {
		echo '<tr><td>' . esc_html( $r['name'] ) . ' <code>' . esc_html( $r['slug'] ) . '</code></td>'
			. '<td><input type="checkbox" name="pgt_on[' . esc_attr( $r['slug'] ) . ']" value="1"' . ( $r['on'] ? ' checked' : '' ) . ' /></td>'
			. '<td>' . esc_html( '' !== $r['address'] ? $r['address'] : 'none' ) . '</td>'
			. '<td><input type="email" name="pgt_email[' . esc_attr( $r['slug'] ) . ']" value="" autocomplete="off" class="regular-text" /></td></tr>';
	}
	echo '</tbody></table><p><button class="button button-primary" name="pgt_save" value="1">Save</button></p></form></div>';
}

if ( function_exists( 'add_action' ) ) {
	add_action( 'admin_menu', function () {
		add_users_page( 'Team contact forms', 'Team contact', 'manage_options', 'pgt-team-contact', 'pgt_admin_page' );
	} );
}

<?php
/**
 * Security experts: storage and the public view model.
 *
 * Builds on the AI experts directory (inc/experts/): a security expert is a WordPress user
 * (IAM or ProsperGenics login) whose _pg_expert_categories contains "security" and who has
 * been approved (_pg_is_expert = '1'). The rich profile is one JSON document in user meta
 * _pgse_profile; the verified flags are staff-only (_pgse_verified).
 */

defined( 'ABSPATH' ) || exit;

const PGSE_META_PROFILE  = '_pgse_profile';
const PGSE_META_VERIFIED = '_pgse_verified';

/** The stored profile, merged over the empty one. */
function pgse_get_profile( $user_id ) {
	$raw  = json_decode( (string) get_user_meta( (int) $user_id, PGSE_META_PROFILE, true ), true );
	return array_merge( pgse_empty_profile(), is_array( $raw ) ? $raw : array() );
}

/** Has this user got a security profile at all? */
function pgse_has_profile( $user_id ) {
	return '' !== (string) get_user_meta( (int) $user_id, PGSE_META_PROFILE, true );
}

/** Is the user listed in the security category? */
function pgse_in_category( $user_id ) {
	$cats = json_decode( (string) get_user_meta( (int) $user_id, '_pg_expert_categories', true ), true );
	return is_array( $cats ) && in_array( PGSE_CATEGORY, $cats, true );
}

/** 'live' (approved), 'pending' (in review), 'draft' (not submitted) for the owner's status line. */
function pgse_status( $user_id ) {
	$flag = (string) get_user_meta( (int) $user_id, '_pg_is_expert', true );
	if ( '1' === $flag && pgse_in_category( $user_id ) ) {
		return 'live';
	}
	return 'pending' === $flag ? 'pending' : 'draft';
}

/**
 * Save a (partial) profile for the owner. Marks the profile as security expert on the first save,
 * and keeps the existing approval status. Returns [ saved profile, errors ].
 */
function pgse_save_profile( $user_id, array $partial ) {
	list( $clean, $errors ) = pgse_sanitize_profile( $partial );
	if ( $errors ) {
		return array( pgse_get_profile( $user_id ), $errors );
	}
	$merged = array_merge( pgse_get_profile( $user_id ), $clean );
	update_user_meta( (int) $user_id, PGSE_META_PROFILE, wp_slash( wp_json_encode( $merged ) ) );

	// Join the security category (keeping the user's other categories).
	$cats = json_decode( (string) get_user_meta( (int) $user_id, '_pg_expert_categories', true ), true );
	$cats = is_array( $cats ) ? $cats : array();
	if ( ! in_array( PGSE_CATEGORY, $cats, true ) ) {
		$cats[] = PGSE_CATEGORY;
		update_user_meta( (int) $user_id, '_pg_expert_categories', wp_slash( wp_json_encode( array_values( $cats ) ) ) );
	}
	if ( '' === (string) get_user_meta( (int) $user_id, '_pg_is_expert', true ) ) {
		update_user_meta( (int) $user_id, '_pg_is_expert', 'draft' );
	}
	// The directory headline / title the generic expert pages use.
	if ( isset( $clean['headline'] ) ) {
		update_user_meta( (int) $user_id, '_pg_expert_title', $clean['headline'] );
	}
	return array( $merged, array() );
}

/** Submit for review: only when the required parts are there. Returns missing parts (empty = submitted). */
function pgse_submit_for_review( $user_id ) {
	$missing = pgse_missing_for_review( pgse_get_profile( $user_id ) );
	if ( $missing ) {
		return $missing;
	}
	if ( 'live' !== pgse_status( $user_id ) ) {
		update_user_meta( (int) $user_id, '_pg_is_expert', 'pending' );
		do_action( 'pgse_submitted_for_review', (int) $user_id );
	}
	return array();
}

/** Take the profile off the public pages (back to draft). */
function pgse_unpublish( $user_id ) {
	update_user_meta( (int) $user_id, '_pg_is_expert', 'draft' );
}

/* ───────────── verification (staff only) ───────────── */

/** {expert: bool, certs: [lower-case names], disclosures: [keys]} */
function pgse_verified( $user_id ) {
	$v = json_decode( (string) get_user_meta( (int) $user_id, PGSE_META_VERIFIED, true ), true );
	$v = is_array( $v ) ? $v : array();
	return array(
		'expert'      => ! empty( $v['expert'] ),
		'certs'       => isset( $v['certs'] ) && is_array( $v['certs'] ) ? $v['certs'] : array(),
		'disclosures' => isset( $v['disclosures'] ) && is_array( $v['disclosures'] ) ? $v['disclosures'] : array(),
	);
}

function pgse_cert_key( array $c ) {
	return strtolower( $c['name'] . '|' . $c['issuer'] );
}

function pgse_disclosure_key( array $d ) {
	return strtolower( $d['year'] . '|' . $d['title'] );
}

/** Staff action. $v = {expert, certs[], disclosures[]}; callers must check the capability. */
function pgse_set_verified( $user_id, array $v ) {
	$clean = array(
		'expert'      => ! empty( $v['expert'] ),
		'certs'       => array_values( array_map( 'strval', isset( $v['certs'] ) ? (array) $v['certs'] : array() ) ),
		'disclosures' => array_values( array_map( 'strval', isset( $v['disclosures'] ) ? (array) $v['disclosures'] : array() ) ),
	);
	update_user_meta( (int) $user_id, PGSE_META_VERIFIED, wp_slash( wp_json_encode( $clean ) ) );
}

/* ───────────── public view model ───────────── */

/** The full public data of an approved security expert, or null. $slug is the /experts/ slug. */
function pgse_public( $slug ) {
	$users = prospergenics_expert_users_all();
	if ( ! isset( $users[ $slug ] ) ) {
		return null;
	}
	$user = $users[ $slug ];
	if ( ! pgse_in_category( $user->ID ) || ! pgse_has_profile( $user->ID ) ) {
		return null;
	}
	$p = pgse_get_profile( $user->ID );
	$v = pgse_verified( $user->ID );
	foreach ( $p['certs'] as &$c ) {
		$c['verified'] = in_array( pgse_cert_key( $c ), $v['certs'], true );
	}
	unset( $c );
	foreach ( $p['disclosures'] as &$d ) {
		$d['verified'] = in_array( pgse_disclosure_key( $d ), $v['disclosures'], true );
	}
	unset( $d );
	return array_merge( $p, array(
		'user_id'  => (int) $user->ID,
		'slug'     => $slug,
		'name'     => $user->display_name,
		'verified' => $v['expert'],
		'example'  => '' !== (string) get_user_meta( $user->ID, '_pgse_example', true ), // staff-set: fictional demo profile
		'photo'    => function_exists( 'prospergenics_profiles_photo_url' ) ? (string) prospergenics_profiles_photo_url( $user->ID, 'large' ) : '',
		'url'      => home_url( '/experts/' . $slug . '/' ),
	) );
}

/** The expert's own slug (same rule as the directory). */
function pgse_slug_for_user( $user_id ) {
	$user = get_userdata( (int) $user_id );
	return $user ? prospergenics_expert_user_slug( $user ) : '';
}

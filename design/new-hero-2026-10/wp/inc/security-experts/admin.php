<?php
/**
 * Security experts: staff controls on the wp-admin user screen.
 *
 * Who may use them: users who can edit other users (administrators). They approve a security
 * profile (sets the directory flag) and mark the expert, certifications and disclosures as
 * verified. The shield and the "verified" tags on the public page only ever come from here.
 */

defined( 'ABSPATH' ) || exit;

function pgse_staff_can() {
	return current_user_can( 'edit_users' );
}

add_action( 'edit_user_profile', 'pgse_user_box' );
function pgse_user_box( $user ) {
	if ( ! pgse_staff_can() || ! pgse_has_profile( $user->ID ) ) {
		return;
	}
	$p = pgse_get_profile( $user->ID );
	$v = pgse_verified( $user->ID );
	$s = pgse_status( $user->ID );
	$res = pgse_is_researcher( $user->ID );
	echo '<h2>' . ( $res ? 'Security researcher: publication' : 'Security expert' ) . '</h2><table class="form-table" role="presentation">';
	echo '<tr><th>Status</th><td><strong>' . esc_html( $s ) . '</strong> · ';
	echo '<a href="' . esc_url( $res ? pgr_profile_url( pgse_slug_for_user( $user->ID ) ) : home_url( '/experts/' . pgse_slug_for_user( $user->ID ) . '/' ) ) . '" target="_blank" rel="noopener">public page</a>';
	echo '<br /><label><input type="checkbox" name="pgse_approved" value="1"' . checked( 'live' === $s, true, false ) . ' /> Approved: listed publicly in /experts/category/security/</label>';
	echo wp_nonce_field( 'pgse_staff_' . $user->ID, '_pgse_staff', true, false ) . '</td></tr>';
	if ( ! $res ) { // a credited researcher never gets the shield
		echo '<tr><th>Verified expert</th><td><label><input type="checkbox" name="pgse_verified_expert" value="1"' . checked( $v['expert'], true, false ) . ' /> Identity and standing checked (shows the shield)</label></td></tr>';
	}
	echo '<tr><th>Example profile</th><td><label><input type="checkbox" name="pgse_example" value="1"' . checked( '' !== (string) get_user_meta( $user->ID, '_pgse_example', true ), true, false ) . ' /> Fictional demo: shows an "Example profile" ribbon and noindex</label></td></tr>';
	if ( $p['certs'] && ! $res ) {
		echo '<tr><th>Certifications</th><td>';
		foreach ( $p['certs'] as $c ) {
			$k = pgse_cert_key( $c );
			echo '<label style="display:block"><input type="checkbox" name="pgse_verified_certs[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $v['certs'], true ), true, false ) . ' /> ' . esc_html( $c['name'] . ' (' . $c['issuer'] . ')' ) . '</label>';
		}
		echo '</td></tr>';
	}
	if ( $p['disclosures'] && ! $res ) {
		echo '<tr><th>Track record</th><td>';
		foreach ( $p['disclosures'] as $d ) {
			$k = pgse_disclosure_key( $d );
			echo '<label style="display:block"><input type="checkbox" name="pgse_verified_disclosures[]" value="' . esc_attr( $k ) . '"' . checked( in_array( $k, $v['disclosures'], true ), true, false ) . ' /> ' . esc_html( $d['year'] . ' · ' . $d['title'] ) . '</label>';
		}
		echo '</td></tr>';
	}
	echo '</table>';
}

add_action( 'edit_user_profile_update', 'pgse_user_box_save' );
function pgse_user_box_save( $user_id ) {
	if ( ! pgse_staff_can() || ! pgse_has_profile( $user_id ) || ! isset( $_POST['_pgse_staff'] ) || ! wp_verify_nonce( wp_unslash( $_POST['_pgse_staff'] ), 'pgse_staff_' . $user_id ) ) {
		return;
	}
	$approved = ! empty( $_POST['pgse_approved'] );
	if ( $approved && 'live' !== pgse_status( $user_id ) ) {
		update_user_meta( $user_id, '_pg_is_expert', '1' );
		do_action( 'pgse_approved', (int) $user_id );
	} elseif ( ! $approved && 'live' === pgse_status( $user_id ) ) {
		update_user_meta( $user_id, '_pg_is_expert', 'draft' );
	}
	if ( ! empty( $_POST['pgse_example'] ) ) {
		update_user_meta( $user_id, '_pgse_example', '1' );
	} else {
		delete_user_meta( $user_id, '_pgse_example' );
	}
	if ( pgse_is_researcher( $user_id ) ) {
		return; // researchers are never marked verified: the form does not even show those fields
	}
	pgse_set_verified( $user_id, array(
		'expert'      => ! empty( $_POST['pgse_verified_expert'] ),
		'certs'       => array_map( 'sanitize_text_field', (array) wp_unslash( isset( $_POST['pgse_verified_certs'] ) ? $_POST['pgse_verified_certs'] : array() ) ),
		'disclosures' => array_map( 'sanitize_text_field', (array) wp_unslash( isset( $_POST['pgse_verified_disclosures'] ) ? $_POST['pgse_verified_disclosures'] : array() ) ),
	) );
}

/** Staff get a mail when a profile is submitted for review. */
add_action( 'pgse_submitted_for_review', function ( $user_id ) {
	$u = get_userdata( $user_id );
	if ( $u ) {
		wp_mail( get_option( 'admin_email' ), 'Security expert profile to review: ' . $u->display_name, "A security expert profile was submitted for review.\n\nReview and approve it on the user's screen:\n" . admin_url( 'user-edit.php?user_id=' . (int) $user_id ) . "\n" );
	}
} );

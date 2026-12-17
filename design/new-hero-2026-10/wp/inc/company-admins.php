<?php
/**
 * Partner organisations with administrator accounts (jw-9487).
 *
 * A partner (CodeArmy first) is a pg_company_profile post, shown at /companies/<slug>/
 * (single-pg_company_profile.php). One or more WordPress accounts with the Company role
 * (pg_company) are its administrators: they edit THEIR organisation and nobody else's.
 *
 *   - administrators are stored as one post meta row per user id (_pg_company_admin);
 *   - the organisation's details (tagline, place, website, expertise, what they build, people)
 *     are one JSON meta value (_pg_company_fields), edited in a meta box;
 *   - a Company account cannot publish (inc/platform-roles.php): a new profile is "pending" until
 *     staff publish it. Later edits by an administrator go live at once but are flagged
 *     (_pg_company_changed) so staff can review them: the box on the edit screen shows it;
 *   - staff add and remove administrators and send the invitation (a set-password link by mail;
 *     on test sites the mail goes to the test inbox, like the researcher invitations);
 *   - the first organisations are seeded once from inc/companies.json (written by
 *     design/.../people/build-profiles.py from COMPANIES).
 *
 * The pure helpers come first (tests/test-9487-company-admins.php); the WordPress hooks after.
 */
defined( 'ABSPATH' ) || exit;

const PGC_META_ADMIN   = '_pg_company_admin';
const PGC_META_FIELDS  = '_pg_company_fields';
const PGC_META_CHANGED = '_pg_company_changed';
const PGC_SEED_OPTION  = '_pgc_seeded_v1';

/** Administrator ids from raw meta values: positive integers, no duplicates, in order. */
function pgc_clean_ids( $values ) {
	$out = array();
	foreach ( (array) $values as $v ) {
		$id = (int) $v;
		if ( $id > 0 && ! in_array( $id, $out, true ) ) {
			$out[] = $id;
		}
	}
	return $out;
}

/** The kinds of organisation on /companies/ (slug => [heading, one organisation]). Staff choose it; partner is the default. */
function pgc_kinds() {
	return array(
		'partner' => array( 'Partners', 'Partner' ),
		'member'  => array( 'Member companies', 'Member company' ),
		'other'   => array( 'Other organisations', 'Organisation' ),
	);
}

/** The logo of a company: assets/logo-<slug>.svg|png|webp in the theme, else its featured image, else ''. */
function pgc_logo_url( $post ) {
	$post = get_post( $post );
	if ( ! $post ) {
		return '';
	}
	foreach ( array( 'svg', 'png', 'webp' ) as $ext ) {
		$rel = '/assets/logo-' . sanitize_file_name( $post->post_name ) . '.' . $ext;
		if ( file_exists( get_template_directory() . $rel ) ) {
			return get_template_directory_uri() . $rel;
		}
	}
	$thumb = get_the_post_thumbnail_url( $post, 'medium' );
	return $thumb ? $thumb : '';
}

/** The empty organisation details. */
function pgc_default_fields() {
	return array( 'kind' => 'partner', 'tagline' => '', 'location' => '', 'website' => '', 'expertises' => array(), 'offerings' => array(), 'people' => array() );
}

/** "Title | description" lines to offerings. Pure. */
function pgc_parse_offerings( $text ) {
	$out = array();
	foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line ) {
			continue;
		}
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		$title = mb_substr( sanitize_text_field( $parts[0] ), 0, 60 );
		if ( '' === $title ) {
			continue;
		}
		$out[] = array( 'title' => $title, 'desc' => mb_substr( sanitize_text_field( isset( $parts[1] ) ? $parts[1] : '' ), 0, 240 ) );
		if ( count( $out ) >= 8 ) {
			break;
		}
	}
	return $out;
}

/** The offerings back to the editor's lines. */
function pgc_offerings_to_text( array $offerings ) {
	$lines = array();
	foreach ( $offerings as $o ) {
		$lines[] = $o['title'] . ( '' !== $o['desc'] ? ' | ' . $o['desc'] : '' );
	}
	return implode( "\n", $lines );
}

/** One expertise per line, at most 10 of 40 characters. Pure. */
function pgc_parse_lines( $text, $max = 10, $len = 40 ) {
	$out = array();
	foreach ( preg_split( '/\R/', (string) $text ) as $line ) {
		$line = mb_substr( sanitize_text_field( $line ), 0, $len );
		if ( '' !== $line && ! in_array( $line, $out, true ) ) {
			$out[] = $line;
		}
		if ( count( $out ) >= $max ) {
			break;
		}
	}
	return $out;
}

/** Clean organisation details from raw form input. $may_set_people: only staff choose the people. Pure. */
function pgc_sanitize_fields( array $raw, array $previous, $may_set_people ) {
	$f            = array_merge( pgc_default_fields(), $previous );
	$f['tagline'] = mb_substr( sanitize_text_field( isset( $raw['tagline'] ) ? $raw['tagline'] : '' ), 0, 140 );
	$f['location'] = mb_substr( sanitize_text_field( isset( $raw['location'] ) ? $raw['location'] : '' ), 0, 80 );
	$site         = trim( (string) ( isset( $raw['website'] ) ? $raw['website'] : '' ) );
	$f['website'] = ( '' !== $site && preg_match( '#^https?://[^\s]+$#i', $site ) ) ? esc_url_raw( $site ) : '';
	$f['expertises'] = pgc_parse_lines( isset( $raw['expertises'] ) ? $raw['expertises'] : '' );
	$f['offerings']  = pgc_parse_offerings( isset( $raw['offerings'] ) ? $raw['offerings'] : '' );
	if ( $may_set_people ) {
		$kind = isset( $raw['kind'] ) ? (string) $raw['kind'] : '';
		$f['kind'] = isset( pgc_kinds()[ $kind ] ) ? $kind : ( isset( pgc_kinds()[ $f['kind'] ] ) ? $f['kind'] : 'partner' );
		$f['people'] = array();
		foreach ( preg_split( '/[\s,]+/', (string) ( isset( $raw['people'] ) ? $raw['people'] : '' ) ) as $slug ) {
			$slug = strtolower( preg_replace( '/[^a-z0-9-]/i', '', $slug ) );
			if ( '' !== $slug && ! in_array( $slug, $f['people'], true ) ) {
				$f['people'][] = $slug;
			}
		}
	}
	return $f;
}

/** Should a save by this user flag the profile for staff review? Pure. */
function pgc_flag_for_review( $is_staff, $status ) {
	return ! $is_staff && 'publish' === $status;
}

/** The details of a company profile. */
function pgc_fields( $post_id ) {
	$d = json_decode( (string) get_post_meta( (int) $post_id, PGC_META_FIELDS, true ), true );
	return array_merge( pgc_default_fields(), is_array( $d ) ? $d : array() );
}

/** The administrator account ids of a company profile. */
function pgc_admin_ids( $post_id ) {
	return pgc_clean_ids( get_post_meta( (int) $post_id, PGC_META_ADMIN, false ) );
}

function pgc_is_admin( $post_id, $user_id ) {
	return (int) $user_id > 0 && in_array( (int) $user_id, pgc_admin_ids( $post_id ), true );
}

/** Staff = everyone who can edit other people's posts (editors, administrators). Not the Company role, even while it saves its own organisation. */
function pgc_is_staff( $user_id = 0 ) {
	return $user_id ? user_can( (int) $user_id, 'edit_others_posts' ) : current_user_can( 'edit_others_posts' );
}

/* ───────────────────────── capabilities ───────────────────────── */

// An administrator of an organisation may edit it (not delete it), whoever wrote the post.
add_filter( 'map_meta_cap', function ( $caps, $cap, $user_id, $args ) {
	if ( 'edit_post' !== $cap || empty( $args[0] ) ) {
		return $caps;
	}
	$post = get_post( (int) $args[0] );
	if ( ! $post || 'pg_company_profile' !== $post->post_type || ! pgc_is_admin( $post->ID, $user_id ) ) {
		return $caps;
	}
	return 'publish' === $post->post_status ? array( 'edit_pg_company_profiles', 'edit_published_pg_company_profiles' ) : array( 'edit_pg_company_profiles' );
}, 10, 4 );

// WordPress refuses to save a post whose author is somebody else unless the user may edit others' posts
// (wp_die, HTTP 500: "not allowed to edit posts as this user"). An administrator of an organisation saves
// a post that staff created, so for exactly that request, and only for a post they administer, they get
// that one capability. Nothing else changes: edit_post still comes from map_meta_cap above, and
// pgc_is_staff() does not look at this capability.
add_filter( 'user_has_cap', function ( $allcaps, $caps, $args, $user ) {
	global $pagenow;
	if ( ! empty( $allcaps['edit_others_pg_company_profiles'] ) || 'post.php' !== $pagenow || empty( $_POST['post_ID'] ) || 'editpost' !== ( isset( $_POST['action'] ) ? $_POST['action'] : '' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		return $allcaps;
	}
	$post_id = (int) $_POST['post_ID']; // phpcs:ignore WordPress.Security.NonceVerification
	$post    = get_post( $post_id );
	if ( $post && 'pg_company_profile' === $post->post_type && $user instanceof WP_User && pgc_is_admin( $post_id, (int) $user->ID ) ) {
		$allcaps['edit_others_pg_company_profiles'] = true;
	}
	return $allcaps;
}, 10, 4 );

// The profile ids of an account: its own and those it administers (the account menu link).
add_filter( 'prospergenics_company_profile_ids', function ( $ids, $user_id ) {
	$admin_of = get_posts( array(
		'post_type' => 'pg_company_profile', 'post_status' => array( 'publish', 'future', 'draft', 'pending', 'private' ),
		'meta_key' => PGC_META_ADMIN, 'meta_value' => (int) $user_id, 'fields' => 'ids', 'posts_per_page' => 2, 'no_found_rows' => true,
	) );
	return array_values( array_unique( array_map( 'intval', array_merge( (array) $ids, (array) $admin_of ) ) ) );
}, 10, 2 );

// The company account's list: its own profiles and the ones it administers.
add_action( 'pre_get_posts', function ( $query ) {
	global $pagenow;
	if ( ! is_admin() || 'edit.php' !== $pagenow || ! $query->is_main_query() || 'pg_company_profile' !== $query->get( 'post_type' ) || pgc_is_staff() ) {
		return;
	}
	$uid = get_current_user_id();
	$ids = get_posts( array(
		'post_type' => 'pg_company_profile', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => -1, 'no_found_rows' => true,
		'meta_key' => PGC_META_ADMIN, 'meta_value' => $uid,
	) );
	$own = get_posts( array( 'post_type' => 'pg_company_profile', 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => -1, 'no_found_rows' => true, 'author' => $uid ) );
	$query->set( 'author', '' );
	$query->set( 'post__in', array_merge( array( 0 ), array_map( 'intval', $ids ), array_map( 'intval', $own ) ) );
}, 20 );

/* ───────────────────────── edit screen ───────────────────────── */

add_action( 'add_meta_boxes_pg_company_profile', function () {
	add_meta_box( 'pgc_fields', 'About the organisation', 'pgc_box_fields', 'pg_company_profile', 'normal', 'high' );
	if ( pgc_is_staff() ) {
		add_meta_box( 'pgc_admins', 'Administrators and review', 'pgc_box_admins', 'pg_company_profile', 'side', 'default' );
	}
} );

function pgc_box_fields( $post ) {
	$f = pgc_fields( $post->ID );
	wp_nonce_field( 'pgc_save_' . $post->ID, 'pgc_nonce' );
	echo '<p><label>Tagline<br><input type="text" name="pgc[tagline]" value="' . esc_attr( $f['tagline'] ) . '" class="widefat" maxlength="140"></label></p>';
	echo '<p><label>Place<br><input type="text" name="pgc[location]" value="' . esc_attr( $f['location'] ) . '" class="widefat" maxlength="80"></label></p>';
	echo '<p><label>Website (https://...)<br><input type="url" name="pgc[website]" value="' . esc_attr( $f['website'] ) . '" class="widefat"></label></p>';
	echo '<p><label>Expertise, one per line (max 10)<br><textarea name="pgc[expertises]" rows="4" class="widefat">' . esc_textarea( implode( "\n", $f['expertises'] ) ) . '</textarea></label></p>';
	echo '<p><label>What they build, one per line as <code>Title | short description</code> (max 8)<br><textarea name="pgc[offerings]" rows="6" class="widefat">' . esc_textarea( pgc_offerings_to_text( $f['offerings'] ) ) . '</textarea></label></p>';
	if ( pgc_is_staff() ) {
		echo '<p><label>Kind of organisation (staff only; sorts it on /companies/)<br><select name="pgc[kind]">';
		foreach ( pgc_kinds() as $k => $labels ) {
			echo '<option value="' . esc_attr( $k ) . '"' . selected( $f['kind'], $k, false ) . '>' . esc_html( $labels[1] ) . '</option>';
		}
		echo '</select></label></p>';
		echo '<p><label>People (slugs of /people/ profiles, comma separated; staff only)<br><input type="text" name="pgc[people]" value="' . esc_attr( implode( ', ', $f['people'] ) ) . '" class="widefat"></label></p>';
	}
	echo '<p class="description">The text above the boxes is the "About" story. A new profile is reviewed by ProsperGenics before it is public.</p>';
}

function pgc_box_admins( $post ) {
	$changed = (int) get_post_meta( $post->ID, PGC_META_CHANGED, true );
	if ( $changed ) {
		echo '<p style="background:#fff8e5;padding:8px;border-left:3px solid #dba617"><strong>Changed by a partner administrator</strong> on ' . esc_html( wp_date( 'j M Y H:i', $changed ) ) . '.<br><label><input type="checkbox" name="pgc_reviewed" value="1"> I reviewed it</label></p>';
	}
	echo '<p><strong>Administrators</strong></p>';
	$ids = pgc_admin_ids( $post->ID );
	if ( ! $ids ) {
		echo '<p class="description">None yet.</p>';
	}
	foreach ( $ids as $uid ) {
		$u = get_userdata( $uid );
		if ( ! $u ) {
			continue;
		}
		echo '<p>' . esc_html( $u->display_name ) . ' (' . esc_html( $u->user_email ) . ')<br>'
			. '<label><input type="checkbox" name="pgc_remove[]" value="' . (int) $uid . '"> remove</label> '
			. '<label><input type="checkbox" name="pgc_invite[]" value="' . (int) $uid . '"> send invitation</label></p>';
	}
	echo '<p><label>Add by email<br><input type="email" name="pgc_add_email" class="widefat"></label></p>';
	echo '<p><label>Name (for a new account)<br><input type="text" name="pgc_add_name" class="widefat"></label></p>';
	echo '<p class="description">An account is created with the Company role if the address is new. Nothing is mailed until you tick "send invitation".</p>';
}

/** Add an administrator by email: the existing account or a new Company account. Returns [ user_id, error ]. */
function pgc_add_admin( $post_id, $email, $name ) {
	$email = strtolower( trim( (string) $email ) );
	if ( ! is_email( $email ) ) {
		return array( 0, 'That is not an email address.' );
	}
	$user = get_user_by( 'email', $email );
	if ( ! $user ) {
		$login = sanitize_user( strstr( $email, '@', true ), true );
		$login = '' !== $login ? $login : 'partner';
		$base  = $login;
		for ( $i = 2; username_exists( $login ); $i++ ) {
			$login = $base . $i;
		}
		$uid = wp_insert_user( array( 'user_login' => $login, 'user_email' => $email, 'user_pass' => wp_generate_password( 24 ),
			'display_name' => '' !== trim( (string) $name ) ? sanitize_text_field( $name ) : $login, 'role' => 'pg_company' ) );
		if ( is_wp_error( $uid ) ) {
			return array( 0, $uid->get_error_message() );
		}
		$user = get_userdata( $uid );
	} elseif ( ! user_can( $user, 'edit_pg_company_profiles' ) ) {
		return array( 0, 'This account has no Company role; ask an administrator to change the role first.' );
	}
	if ( ! pgc_is_admin( $post_id, $user->ID ) ) {
		add_post_meta( $post_id, PGC_META_ADMIN, (int) $user->ID );
	}
	return array( (int) $user->ID, '' );
}

/** Staff action: mail the set-password link. Uses the researcher mail path (test sink) and refuses without it. */
function pgc_invite( $user_id, $post_id ) {
	$user = get_userdata( (int) $user_id );
	if ( ! $user || ! pgc_is_admin( $post_id, $user_id ) ) {
		return array( false, 'Not an administrator of this organisation.' );
	}
	if ( ! function_exists( 'pgr_send_mail' ) ) {
		return array( false, 'The mail path with the test-site safeguard is not available; not sending.' );
	}
	$key = get_password_reset_key( $user );
	if ( is_wp_error( $key ) ) {
		return array( false, $key->get_error_message() );
	}
	$link = network_site_url( 'wp-login.php?action=rp&key=' . rawurlencode( $key ) . '&login=' . rawurlencode( $user->user_login ), 'login' );
	$body = 'Hello ' . $user->display_name . ",\n\nYou are an administrator of " . get_the_title( $post_id ) . " on ProsperGenics. "
		. "Choose your password here (the link works once and for a limited time):\n" . $link . "\n\n"
		. "After that you can change the organisation's page at " . admin_url( 'post.php?post=' . (int) $post_id . '&action=edit' ) . ". "
		. "A new page is public after ProsperGenics has looked at it; later changes are reviewed afterwards. You can only edit your own organisation.\n\n"
		. "If you did not expect this, write to info@prospergenics.com.\n\nProsperGenics\n";
	$sent = pgr_send_mail( $user->user_email, 'Manage ' . get_the_title( $post_id ) . ' on ProsperGenics', $body, 'pgc_invite', (int) $user_id );
	return is_wp_error( $sent ) ? array( false, $sent->get_error_message() ) : array( true, '' );
}

add_action( 'save_post_pg_company_profile', function ( $post_id, $post ) {
	if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_revision( $post_id ) || empty( $_POST['pgc_nonce'] ) // phpcs:ignore WordPress.Security.NonceVerification
		|| ! wp_verify_nonce( wp_unslash( $_POST['pgc_nonce'] ), 'pgc_save_' . $post_id ) || ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	$staff = pgc_is_staff();
	$raw   = isset( $_POST['pgc'] ) && is_array( $_POST['pgc'] ) ? wp_unslash( $_POST['pgc'] ) : array();
	update_post_meta( $post_id, PGC_META_FIELDS, wp_slash( wp_json_encode( pgc_sanitize_fields( $raw, pgc_fields( $post_id ), $staff ) ) ) );
	if ( pgc_flag_for_review( $staff, $post->post_status ) ) {
		update_post_meta( $post_id, PGC_META_CHANGED, time() );
	}
	if ( ! $staff ) {
		return;
	}
	if ( ! empty( $_POST['pgc_reviewed'] ) ) {
		delete_post_meta( $post_id, PGC_META_CHANGED );
	}
	foreach ( (array) ( isset( $_POST['pgc_remove'] ) ? $_POST['pgc_remove'] : array() ) as $uid ) {
		delete_post_meta( $post_id, PGC_META_ADMIN, (int) $uid );
	}
	$notices = array();
	if ( ! empty( $_POST['pgc_add_email'] ) ) {
		list( $uid, $err ) = pgc_add_admin( $post_id, wp_unslash( $_POST['pgc_add_email'] ), isset( $_POST['pgc_add_name'] ) ? wp_unslash( $_POST['pgc_add_name'] ) : '' );
		$notices[] = $uid ? 'Administrator added.' : $err;
	}
	foreach ( (array) ( isset( $_POST['pgc_invite'] ) ? $_POST['pgc_invite'] : array() ) as $uid ) {
		list( $ok, $err ) = pgc_invite( (int) $uid, $post_id );
		$notices[] = $ok ? 'Invitation sent.' : 'Invitation not sent: ' . $err;
	}
	if ( $notices ) {
		set_transient( 'pgc_notice_' . get_current_user_id(), $notices, 60 );
	}
}, 10, 2 );

add_action( 'admin_notices', function () {
	$n = get_transient( 'pgc_notice_' . get_current_user_id() );
	if ( $n ) {
		delete_transient( 'pgc_notice_' . get_current_user_id() );
		foreach ( (array) $n as $m ) {
			echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $m ) . '</p></div>';
		}
	}
} );

/* ───────────────────────── seed ───────────────────────── */

// Once: create the organisations of inc/companies.json that do not exist yet (CodeArmy was a static page).
add_action( 'init', function () {
	if ( get_option( PGC_SEED_OPTION ) || ! post_type_exists( 'pg_company_profile' ) ) {
		return;
	}
	$file = get_template_directory() . '/inc/companies.json';
	$data = is_readable( $file ) ? json_decode( (string) file_get_contents( $file ), true ) : null;
	if ( ! is_array( $data ) || empty( $data['companies'] ) ) {
		return;
	}
	$staff = get_users( array( 'role' => 'administrator', 'number' => 1, 'fields' => 'ID' ) );
	foreach ( $data['companies'] as $c ) {
		if ( empty( $c['slug'] ) || get_posts( array( 'post_type' => 'pg_company_profile', 'name' => $c['slug'], 'post_status' => 'any', 'fields' => 'ids', 'posts_per_page' => 1 ) ) ) {
			continue;
		}
		$id = wp_insert_post( array( 'post_type' => 'pg_company_profile', 'post_status' => 'publish', 'post_name' => $c['slug'],
			'post_title' => $c['name'], 'post_content' => $c['story'], 'post_author' => $staff ? (int) $staff[0] : 0 ), true );
		if ( ! is_wp_error( $id ) ) {
			update_post_meta( $id, PGC_META_FIELDS, wp_slash( wp_json_encode( array_merge( pgc_default_fields(), array(
				'tagline' => $c['tagline'], 'location' => $c['location'], 'website' => $c['website'],
				'expertises' => $c['expertises'], 'offerings' => $c['offerings'], 'people' => $c['people'] ) ) ) ) );
		}
	}
	update_option( PGC_SEED_OPTION, time(), true );
}, 30 );

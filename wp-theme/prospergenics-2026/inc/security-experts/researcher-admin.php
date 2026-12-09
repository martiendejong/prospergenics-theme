<?php
/**
 * Security researchers: staff tools in wp-admin.
 *
 *   Users > Security researchers   import the consent export as DRAFT profiles (preview first), overview, recent relays
 *   Users > Edit user              per researcher: mode, contact on/off, known email, invitation, review of waiting edits
 *   wp pgse-researchers import     the same import from the command line (dry run unless --apply)
 *
 * Everything here needs the edit_users capability (administrators). Nothing publishes: the existing
 * "Approved" checkbox on the user screen (admin.php) stays the only way to put a profile live.
 */

defined( 'ABSPATH' ) || exit;

/** The text of the credit, with {name}, that a new researcher gets unless the file has its own. */
function pgr_default_story() {
	return '{name} reported security issues in IAM System in December 2026 and helped us fix them.';
}

function pgr_admin_url() {
	return admin_url( 'users.php?page=pgr-researchers' );
}

add_action( 'admin_menu', function () {
	add_users_page( 'Security researchers', 'Security researchers', 'edit_users', 'pgr-researchers', 'pgr_admin_page' );
} );

add_action( 'admin_notices', function () {
	$key = 'pgr_notice_' . get_current_user_id();
	$msg = get_transient( $key );
	if ( $msg ) {
		delete_transient( $key );
		echo '<div class="notice notice-info is-dismissible"><p>' . esc_html( $msg ) . '</p></div>';
	}
} );

function pgr_notice( $msg ) {
	set_transient( 'pgr_notice_' . get_current_user_id(), (string) $msg, 5 * MINUTE_IN_SECONDS );
}

/** All researchers (any status), for the overview. */
function pgr_all_researchers() {
	$ids = get_users( array( 'meta_key' => PGSE_META_KIND, 'meta_value' => 'researcher', 'fields' => 'ids', 'number' => 500, 'orderby' => 'display_name' ) );
	$out = array();
	foreach ( $ids as $id ) {
		$out[] = (int) $id;
	}
	return $out;
}

/** The admin page. Preview and apply are two POSTs: apply uses the stored plan, never the form again. */
function pgr_admin_page() {
	if ( ! current_user_can( 'edit_users' ) ) {
		wp_die( 'Not allowed.', '', array( 'response' => 403 ) );
	}
	$plan    = null;
	$results = null;
	$errors  = array();
	$action  = isset( $_POST['pgr_action'] ) ? sanitize_key( wp_unslash( $_POST['pgr_action'] ) ) : '';
	if ( $action ) {
		check_admin_referer( 'pgr_admin', '_pgr_nonce' );
	}
	if ( 'preview' === $action ) {
		$text = isset( $_POST['pgr_text'] ) ? (string) wp_unslash( $_POST['pgr_text'] ) : '';
		if ( ! empty( $_FILES['pgr_file']['tmp_name'] ) && is_uploaded_file( $_FILES['pgr_file']['tmp_name'] ) && (int) $_FILES['pgr_file']['size'] < 1048576 ) {
			$text = (string) file_get_contents( $_FILES['pgr_file']['tmp_name'] ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		}
		list( $rows, $errors ) = pgr_import_parse( $text );
		if ( $rows ) {
			$story = isset( $_POST['pgr_story'] ) ? sanitize_textarea_field( wp_unslash( $_POST['pgr_story'] ) ) : pgr_default_story();
			$line  = isset( $_POST['pgr_line'] ) ? sanitize_text_field( wp_unslash( $_POST['pgr_line'] ) ) : 'Security researcher';
			$plan  = pgr_import_plan( $rows, array( 'default_story' => $story, 'default_credit_line' => $line ), pgr_import_env() );
			$token = bin2hex( random_bytes( 8 ) );
			set_transient( 'pgr_plan_' . $token, array( 'user' => get_current_user_id(), 'plan' => $plan ), 15 * MINUTE_IN_SECONDS );
			$plan = array( 'token' => $token, 'items' => $plan );
		}
	} elseif ( in_array( $action, array( 'retry', 'forward', 'discard' ), true ) ) {
		$id = isset( $_POST['pgr_id'] ) ? (int) $_POST['pgr_id'] : 0;
		if ( 'retry' === $action ) {
			list( , $msg ) = pgr_relay_retry( $id );
		} elseif ( 'forward' === $action ) {
			$me            = wp_get_current_user();
			list( , $msg ) = pgr_relay_forward( $id, $me->user_email );
		} else {
			$msg = pgr_relay_discard( $id ) ? 'Discarded.' : 'Nothing to discard.';
		}
		$errors[] = $msg;
	} elseif ( 'health' === $action ) {
		$e        = pgr_health_run();
		$errors[] = 'Health check: ' . ( $e['ok'] ? 'the mail server accepted the test mail (token ' . $e['token'] . ').' : 'FAILED: ' . $e['error'] );
	} elseif ( 'apply' === $action ) {
		$token  = isset( $_POST['pgr_token'] ) ? preg_replace( '/[^0-9a-f]/', '', (string) wp_unslash( $_POST['pgr_token'] ) ) : '';
		$stored = get_transient( 'pgr_plan_' . $token );
		if ( is_array( $stored ) && (int) $stored['user'] === get_current_user_id() ) {
			delete_transient( 'pgr_plan_' . $token );
			$results = pgr_import_apply( $stored['plan'], 'wp-admin' );
		} else {
			$errors[] = 'The preview expired. Upload the file again.';
		}
	}

	echo '<div class="wrap"><h1>Security researchers</h1>';
	echo '<p>Credited reporters, not hired experts. Profiles are created as <strong>drafts</strong>: nothing is published and nobody is mailed. Approve each one on its user screen.</p>';
	foreach ( $errors as $er ) {
		echo '<div class="notice notice-error"><p>' . esc_html( $er ) . '</p></div>';
	}
	if ( $results ) {
		echo '<h2>Result</h2><table class="widefat striped"><thead><tr><th>Name</th><th>Slug</th><th>Result</th><th>Note</th></tr></thead><tbody>';
		foreach ( $results as $r ) {
			echo '<tr><td>' . esc_html( $r['label'] ) . '</td><td>' . esc_html( $r['slug'] ) . '</td><td>' . esc_html( $r['result'] ) . ( $r['uid'] ? ' · <a href="' . esc_url( admin_url( 'user-edit.php?user_id=' . (int) $r['uid'] ) ) . '">open</a>' : '' ) . '</td><td>' . esc_html( $r['error'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	if ( $plan ) {
		$n = 0;
		echo '<h2>Preview (nothing is created yet)</h2><table class="widefat striped"><thead><tr><th>#</th><th>Credit name</th><th>Slug</th><th>Credit line</th><th>Mode</th><th>Contact</th><th>Action</th></tr></thead><tbody>';
		foreach ( $plan['items'] as $it ) {
			$d = $it['data'];
			$n += in_array( $it['action'], array( 'create', 'update' ), true ) ? 1 : 0;
			echo '<tr><td>' . (int) $it['line'] . '</td><td>' . esc_html( $it['label'] ) . '</td><td>' . esc_html( $it['slug'] ) . '</td><td>' . esc_html( $d ? $d['credit_line'] : '' ) . '</td><td>' . esc_html( $d ? $d['mode'] : '' ) . '</td><td>' . ( $d ? ( $d['contact'] ? 'ON' : 'off' ) : '' ) . '</td><td><strong>' . esc_html( $it['action'] ) . '</strong>' . ( $it['reason'] ? '<br />' . esc_html( $it['reason'] ) : '' ) . '</td></tr>';
		}
		echo '</tbody></table>';
		if ( $n ) {
			echo '<form method="post" style="margin:1rem 0">' . wp_nonce_field( 'pgr_admin', '_pgr_nonce', true, false ) . '<input type="hidden" name="pgr_action" value="apply" /><input type="hidden" name="pgr_token" value="' . esc_attr( $plan['token'] ) . '" />'
				. '<button class="button button-primary" type="submit">Create ' . (int) $n . ' draft profile(s)</button> <span class="description">No mail is sent. Profiles stay drafts until you approve them.</span></form>';
		}
	}

	echo '<h2>Import the consent export</h2><form method="post" enctype="multipart/form-data">' . wp_nonce_field( 'pgr_admin', '_pgr_nonce', true, false ) . '<input type="hidden" name="pgr_action" value="preview" />'
		. '<p>The JengoMail consent export (CSV or JSON, <code>/api/consent/export?listing=yes</code>) plus the columns <code>slug</code> (required, explicit), <code>creditLine</code>, <code>contact</code> (yes/no, default no), <code>mode</code> (listing/account, default listing), <code>bio</code>, <code>links</code>, <code>story</code>. People who are anonymous or have no explicit listing yes are skipped.</p>'
		. '<p><input type="file" name="pgr_file" accept=".csv,.json,text/csv,application/json" /> or paste:</p><p><textarea name="pgr_text" rows="8" style="width:100%;max-width:60rem;font-family:monospace"></textarea></p>'
		. '<p><label>Default credit text (<code>{name}</code> = credit name)<br /><textarea name="pgr_story" rows="3" style="width:100%;max-width:60rem">' . esc_textarea( pgr_default_story() ) . '</textarea></label></p>'
		. '<p><label>Default credit line <input type="text" name="pgr_line" value="Security researcher" /></label></p>'
		. '<p><button class="button" type="submit">Preview</button></p></form>';

	echo '<h2>Researchers</h2>';
	$ids = pgr_all_researchers();
	if ( ! $ids ) {
		echo '<p>None yet.</p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>Credit name</th><th>Page</th><th>Status</th><th>Mode</th><th>Contact</th><th>Known email</th><th>Edits waiting</th></tr></thead><tbody>';
		foreach ( $ids as $id ) {
			$u    = get_userdata( $id );
			$slug = pgse_slug_for_user( $id );
			$st   = pgse_status( $id );
			echo '<tr><td><a href="' . esc_url( admin_url( 'user-edit.php?user_id=' . $id ) ) . '">' . esc_html( $u->display_name ) . '</a></td>'
				. '<td>' . ( 'live' === $st ? '<a href="' . esc_url( pgr_profile_url( $slug ) ) . '" target="_blank" rel="noopener">/' . esc_html( $slug ) . '/</a>' : esc_html( $slug ) ) . '</td>'
				. '<td>' . esc_html( $st ) . '</td><td>' . esc_html( pgr_mode( $id ) ) . '</td><td>' . ( pgr_contact_enabled( $id ) ? ( pgr_contact_active( $id ) ? 'ON' : 'ON but no email: form hidden' ) : 'off' ) . '</td>'
				. '<td>' . ( '' !== pgr_known_email( $id ) ? esc_html( pgr_mask_email( pgr_known_email( $id ) ) ) : 'none' ) . '</td><td>' . esc_html( pgse_changes_state( $id ) ?: '-' ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}

	// Failed relays still hold their message: staff can retry, forward to themselves, or discard.
	echo '<h2 id="pgr-failed">Failed relays (message kept ' . (int) PGR_FAILED_RETENTION_DAYS . ' days)</h2>';
	$failed = pgr_failed_relays( 50 );
	if ( ! $failed ) {
		echo '<p>None. A message that the mail server accepted is wiped from the log at once.</p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>When (UTC)</th><th>Researcher</th><th>Visitor</th><th>Message</th><th>Error</th><th>Action</th></tr></thead><tbody>';
		foreach ( $failed as $f ) {
			$c = json_decode( (string) $f['payload'], true );
			$c = is_array( $c ) ? $c : array( 'name' => '?', 'email' => '?', 'message' => '?', 'company' => '' );
			$u = get_userdata( (int) $f['researcher_id'] );
			echo '<tr><td>' . esc_html( $f['created_gmt'] ) . '</td><td>' . esc_html( $u ? $u->display_name : '?' ) . '</td><td>' . esc_html( $c['name'] . ( $c['company'] ? ' (' . $c['company'] . ')' : '' ) ) . '<br />' . esc_html( $c['email'] ) . '</td><td style="max-width:28rem;white-space:pre-wrap">' . esc_html( $c['message'] ) . '</td><td>' . esc_html( (string) $f['error'] ) . '<br />attempts: ' . (int) $f['attempts'] . '</td><td>'
				. '<form method="post" style="display:inline">' . wp_nonce_field( 'pgr_admin', '_pgr_nonce', true, false ) . '<input type="hidden" name="pgr_id" value="' . (int) $f['id'] . '" />'
				. '<button class="button" name="pgr_action" value="retry">Retry</button> <button class="button" name="pgr_action" value="forward">Forward to me</button> <button class="button" name="pgr_action" value="discard" data-c="Delete this message without sending it?" onclick="return confirm(this.dataset.c)">Discard</button></form></td></tr>';
		}
		echo '</tbody></table>';
	}

	echo '<h2>Recent relays (metadata only)</h2><p class="description">Time, researcher, status and message id, kept 12 months. No message text and no visitor address once the mail server accepted it. "Accepted" means the mail server took the message; later bounces are not seen here.</p>';
	$rel = pgr_recent_relays( 20 );
	if ( ! $rel ) {
		echo '<p>None.</p>';
	} else {
		echo '<table class="widefat striped"><thead><tr><th>When (UTC)</th><th>Researcher</th><th>Status</th><th>From</th><th>Message id</th></tr></thead><tbody>';
		foreach ( $rel as $r ) {
			$u = get_userdata( (int) $r['researcher_id'] );
			echo '<tr><td>' . esc_html( $r['created_gmt'] ) . '</td><td>' . esc_html( $u ? $u->display_name : '?' ) . '</td><td>' . esc_html( $r['status'] ) . ( 'failed' === $r['status'] || 'spam' === $r['status'] ? ': ' . esc_html( (string) $r['error'] ) : '' ) . '</td><td>' . esc_html( $r['from_used'] ?: '-' ) . '</td><td><code>' . esc_html( $r['message_id'] ) . '</code></td></tr>';
		}
		echo '</tbody></table>';
	}

	echo '<h2>Mail delivery health</h2><p class="description">A test mail from ' . esc_html( pgr_relay_from() ) . ' to ' . esc_html( pgr_health_to() ) . ' runs daily. It proves that the mail server accepts that sender. It does not see bounces after acceptance; whether the mail lands in the inbox can be checked by looking for the token in the subject.</p>';
	echo '<form method="post">' . wp_nonce_field( 'pgr_admin', '_pgr_nonce', true, false ) . '<input type="hidden" name="pgr_action" value="health" /><button class="button" type="submit">Run the health check now</button></form>';
	$h = pgr_health_log();
	if ( $h ) {
		echo '<table class="widefat striped" style="margin-top:1rem"><thead><tr><th>When (UTC)</th><th>Result</th><th>From used</th><th>Token</th><th>Error</th></tr></thead><tbody>';
		foreach ( array_slice( $h, 0, 10 ) as $e ) {
			echo '<tr><td>' . esc_html( $e['time'] ) . '</td><td>' . ( $e['ok'] ? 'accepted' : 'FAILED' ) . '</td><td>' . esc_html( $e['from'] ) . '</td><td><code>' . esc_html( $e['token'] ) . '</code></td><td>' . esc_html( $e['error'] ) . '</td></tr>';
		}
		echo '</tbody></table>';
	}
	echo '</div>';
}

/* ───────────────────────── the user screen ───────────────────────── */

add_action( 'edit_user_profile', 'pgr_user_box', 11 );
function pgr_user_box( $user ) {
	if ( ! current_user_can( 'edit_users' ) || ! pgse_is_researcher( $user->ID ) ) {
		return;
	}
	$id    = (int) $user->ID;
	$known = pgr_known_email( $id );
	$cons  = json_decode( (string) get_user_meta( $id, PGR_META_CONSENT, true ), true );
	$inv   = json_decode( (string) get_user_meta( $id, PGR_META_INVITED, true ), true );
	echo '<h2>Security researcher (credit page)</h2><table class="form-table" role="presentation">';
	echo wp_nonce_field( 'pgr_staff_' . $id, '_pgr_staff', true, false );
	echo '<tr><th>Mode</th><td><select name="pgr_mode">';
	foreach ( array( 'listing' => 'Listing only: staff manage the page, nobody logs in', 'account' => 'Own account: the person logs in and edits (staff review before publish)' ) as $v => $label ) {
		echo '<option value="' . esc_attr( $v ) . '"' . selected( pgr_mode( $id ), $v, false ) . '>' . esc_html( $label ) . '</option>';
	}
	echo '</select></td></tr>';
	echo '<tr><th>Contact</th><td><label><input type="checkbox" name="pgr_contact" value="1"' . checked( pgr_contact_enabled( $id ), true, false ) . ' /> Show a contact form. Messages are relayed from info@prospergenics.com to the known email; the team gets a copy.</label><br /><span class="description">Default OFF. When off, the page has no form, no contact heading and no availability claim.</span></td></tr>';
	$prof  = pgse_get_profile( $id );
	$lines = array_map( function ( $a ) { return $a['title'] . ( ! empty( $a['critical'] ) ? ' (critical)' : '' ); }, $prof['areas'] );
	echo '<tr><th>Credited for</th><td><textarea name="pgr_areas" rows="4" class="large-text" style="max-width:36rem">' . esc_textarea( implode( "
", $lines ) ) . '</textarea><br /><span class="description">One area per line, without technical details; add (critical) to flag one. Shown as the timeline, the count and the chips on the researchers page. Changes are published at once (staff).</span></td></tr>';
	echo '<tr><th>Handle</th><td><input type="text" name="pgr_handle" value="' . esc_attr( $prof['handle'] ) . '" class="regular-text" maxlength="40" placeholder="@name" /> <span class="description">Optional, e.g. a GitHub handle.</span></td></tr>';
	echo '<tr><th>Known email (private)</th><td><input type="email" name="pgr_email" value="' . esc_attr( $known ) . '" class="regular-text" autocomplete="off" /><br /><span class="description">Never shown on the site. Used only for the relay and the invitation.</span></td></tr>';
	if ( 'account' === pgr_mode( $id ) ) {
		echo '<tr><th>Invitation</th><td><label><input type="checkbox" name="pgr_invite" value="1" /> Send the account invitation now (link valid 7 days)</label>'
			. ( is_array( $inv ) ? '<br /><span class="description">Last: ' . esc_html( gmdate( 'Y-m-d H:i', (int) $inv['time'] ) ) . ' UTC · ' . ( ! empty( $inv['sent'] ) ? 'sent' : 'FAILED' ) . ( ! empty( $inv['to_sink'] ) ? ' to the test inbox' : '' ) . '</span>' : '' )
			. ( '' !== pgr_mail_sink() ? '<br /><span class="description">Test site: all researcher mail goes to ' . esc_html( pgr_mail_sink() ) . '.</span>' : '' ) . '</td></tr>';
	}
	if ( is_array( $cons ) ) {
		echo '<tr><th>Consent</th><td><span class="description">Source: ' . esc_html( (string) ( $cons['source'] ?? '' ) ) . ' · recommendation: ' . esc_html( var_export( $cons['recommendation'] ?? null, true ) ) . ' · call: ' . esc_html( var_export( $cons['call'] ?? null, true ) ) . ( ! empty( $cons['note'] ) ? ' · ' . esc_html( $cons['note'] ) : '' ) . '</span></td></tr>';
	}
	$missing = pgse_missing_for_review( pgse_get_profile( $id ), 'researcher' );
	if ( $missing ) {
		echo '<tr><th>Not ready</th><td>Missing before approving: ' . esc_html( implode( ', ', $missing ) ) . '.</td></tr>';
	}
	$ch = pgse_changes_state( $id );
	if ( '' !== $ch ) {
		$live = pgse_get_profile( $id );
		$new  = pgse_get_working_profile( $id );
		echo '<tr><th>Edits waiting (' . esc_html( $ch ) . ')</th><td><table class="widefat"><thead><tr><th>Field</th><th>Published</th><th>Proposed</th></tr></thead><tbody>';
		foreach ( array( 'headline', 'story', 'bio', 'links', 'location', 'languages', 'quote', 'pgp', 'stats', 'radar', 'focus', 'certs' ) as $k ) {
			if ( wp_json_encode( $live[ $k ] ) !== wp_json_encode( $new[ $k ] ) ) {
				echo '<tr><td>' . esc_html( $k ) . '</td><td><code>' . esc_html( is_array( $live[ $k ] ) ? wp_json_encode( $live[ $k ] ) : (string) $live[ $k ] ) . '</code></td><td><code>' . esc_html( is_array( $new[ $k ] ) ? wp_json_encode( $new[ $k ] ) : (string) $new[ $k ] ) . '</code></td></tr>';
			}
		}
		echo '</tbody></table><p><label><input type="radio" name="pgr_changes" value="" checked /> Leave</label> &nbsp; <label><input type="radio" name="pgr_changes" value="publish" /> Publish these edits</label> &nbsp; <label><input type="radio" name="pgr_changes" value="discard" /> Discard them</label></p></td></tr>';
	}
	echo '</table>';
}

add_action( 'edit_user_profile_update', 'pgr_user_box_save', 9 );
function pgr_user_box_save( $user_id ) {
	if ( ! current_user_can( 'edit_users' ) || ! pgse_is_researcher( $user_id ) || ! isset( $_POST['_pgr_staff'] ) || ! wp_verify_nonce( wp_unslash( $_POST['_pgr_staff'] ), 'pgr_staff_' . $user_id ) ) {
		return;
	}
	$mode = isset( $_POST['pgr_mode'] ) && in_array( $_POST['pgr_mode'], PGR_MODES, true ) ? (string) $_POST['pgr_mode'] : 'listing';
	update_user_meta( $user_id, PGR_META_CONTACT, ! empty( $_POST['pgr_contact'] ) ? '1' : '0' );
	$email = isset( $_POST['pgr_email'] ) ? strtolower( trim( sanitize_email( wp_unslash( $_POST['pgr_email'] ) ) ) ) : '';
	if ( '' === $email ) {
		delete_user_meta( $user_id, PGR_META_EMAIL );
	} elseif ( is_email( $email ) ) {
		update_user_meta( $user_id, PGR_META_EMAIL, $email );
	}
	if ( isset( $_POST['pgr_areas'] ) ) {
		pgr_staff_set_credit( $user_id, pgr_parse_areas( preg_split( '/?
/', (string) wp_unslash( $_POST['pgr_areas'] ) ) ), isset( $_POST['pgr_handle'] ) ? (string) wp_unslash( $_POST['pgr_handle'] ) : '' );
	}
	$old_mode = pgr_mode( $user_id );
	update_user_meta( $user_id, PGR_META_MODE, $mode );
	if ( 'listing' === $mode && 'listing' !== $old_mode ) {
		// Back to staff-managed: no login any more, and the real address leaves the WordPress user record again.
		delete_user_meta( $user_id, PGR_META_INVITE_TOKEN );
		$slug = pgse_slug_for_user( $user_id );
		pgr_without_mail( function () use ( $user_id, $slug ) {
			wp_update_user( array( 'ID' => (int) $user_id, 'user_email' => pgr_placeholder_email( $slug ) ) );
		} );
	}
	$ch = isset( $_POST['pgr_changes'] ) ? sanitize_key( wp_unslash( $_POST['pgr_changes'] ) ) : '';
	if ( 'publish' === $ch && pgse_publish_changes( $user_id ) ) {
		pgr_notice( 'The waiting edits are now published.' );
	} elseif ( 'discard' === $ch ) {
		pgse_discard_changes( $user_id );
		pgr_notice( 'The waiting edits were discarded.' );
	}
	if ( ! empty( $_POST['pgr_invite'] ) && 'account' === $mode ) {
		list( , $msg ) = pgr_invite( $user_id );
		pgr_notice( $msg );
	}
}

/** Staff set what a researcher is credited for. Goes live at once (it is staff's own statement), also into a waiting draft copy. */
function pgr_staff_set_credit( $user_id, array $areas, $handle ) {
	$changes = array( 'areas' => $areas, 'handle' => $handle );
	pgse_save_profile( $user_id, $changes, true );
	if ( '' !== pgse_changes_state( $user_id ) ) {
		list( $clean ) = pgse_sanitize_profile( $changes );
		$draft         = array_merge( pgse_get_working_profile( $user_id ), $clean );
		update_user_meta( (int) $user_id, PGSE_META_DRAFT, wp_slash( wp_json_encode( $draft ) ) );
	}
}

/** Staff get a mail when a researcher sends edits of a live page for review. */
add_action( 'pgse_changes_submitted', function ( $user_id ) {
	$u = get_userdata( $user_id );
	if ( $u ) {
		wp_mail( get_option( 'admin_email' ), 'Researcher page edits to review: ' . $u->display_name, "A security researcher changed their published page. The public page still shows the old text until you publish the edits.\n\nReview them on the user's screen:\n" . admin_url( 'user-edit.php?user_id=' . (int) $user_id ) . "\n" );
	}
} );

/* ───────────────────────── WP-CLI ───────────────────────── */

if ( defined( 'WP_CLI' ) && WP_CLI ) {
	/**
	 * Import researchers from the consent export.
	 *
	 * ## OPTIONS
	 * <file>             CSV or JSON.
	 * [--apply]          Create the drafts (default: dry run, prints the plan).
	 * [--story=<text>]   Default credit text, {name} = credit name.
	 */
	WP_CLI::add_command( 'pgse-researchers import', function ( $args, $assoc ) {
		$text = is_readable( $args[0] ) ? (string) file_get_contents( $args[0] ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions
		list( $rows, $errors ) = pgr_import_parse( $text );
		if ( $errors ) {
			WP_CLI::error( implode( ' ', $errors ) );
		}
		$plan = pgr_import_plan( $rows, array( 'default_story' => isset( $assoc['story'] ) ? $assoc['story'] : pgr_default_story() ), pgr_import_env() );
		foreach ( $plan as $it ) {
			WP_CLI::log( sprintf( '%-8s %-24s %-20s %s', $it['action'], $it['label'], $it['slug'], $it['reason'] ) );
		}
		if ( ! empty( $assoc['apply'] ) ) {
			foreach ( pgr_import_apply( $plan, 'wp-cli' ) as $r ) {
				WP_CLI::log( $r['slug'] . ': ' . $r['result'] . ( $r['error'] ? ' (' . $r['error'] . ')' : '' ) );
			}
		} else {
			WP_CLI::log( 'Dry run. Add --apply to create the drafts.' );
		}
	} );
}

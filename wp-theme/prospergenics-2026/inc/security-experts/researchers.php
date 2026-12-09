<?php
/**
 * Security RESEARCHERS: people who reported vulnerabilities, gave a written yes to being credited and
 * listed, and are shown on a credit page. They are not experts hired through ProsperGenics, so a
 * researcher profile never carries the verified shield, "memberOf ProsperGenics", an "accepting
 * requests" claim or the "brokered by ProsperGenics" block (render.php branches on $e['kind']).
 *
 * A researcher is a WordPress user like a security expert (same profile JSON, same editor, same
 * review flow) with extra staff-controlled settings in user meta:
 *
 *   _pgse_kind        'researcher'                        (data.php)
 *   _pgr_mode         'listing' (staff-managed, nobody can log in) | 'account' (they log in and self-manage)
 *   _pgr_contact      '1' = a contact form on the page; absent/'0' = OFF (the default)
 *   _pgr_known_email  the address the person gave us. PRIVATE: never in HTML, JSON-LD or a public JSON;
 *                     only used to relay contact messages and to send the account invitation.
 *   _pgr_consent      staff-only evidence (source mail, recommendation, call, note)
 *
 * Staff create DRAFT profiles from the consent export (import below, a pure parser + planner so it can
 * be tested without WordPress). Nothing here publishes anything: approval stays a staff action.
 */

defined( 'ABSPATH' ) || exit;

const PGR_META_MODE    = '_pgr_mode';
const PGR_META_CONTACT = '_pgr_contact';
const PGR_META_EMAIL   = '_pgr_known_email';
const PGR_META_CONSENT = '_pgr_consent';
const PGR_META_INVITED = '_pgr_invited';
const PGR_MODES        = array( 'listing', 'account' );

/* ───────────────────────── urls and settings ───────────────────────── */

function pgr_index_url() {
	return home_url( '/security-researchers/' );
}

function pgr_profile_url( $slug ) {
	return home_url( '/security-researchers/' . rawurlencode( $slug ) . '/' );
}

/** 'listing' (default) or 'account'. */
function pgr_mode( $user_id ) {
	$m = (string) get_user_meta( (int) $user_id, PGR_META_MODE, true );
	return in_array( $m, PGR_MODES, true ) ? $m : 'listing';
}

/** The private address the person gave us, or ''. Staff and the relay only. */
function pgr_known_email( $user_id ) {
	$e = trim( (string) get_user_meta( (int) $user_id, PGR_META_EMAIL, true ) );
	return is_email( $e ) ? strtolower( $e ) : '';
}

/** Did staff switch the contact form on? Default: no. */
function pgr_contact_enabled( $user_id ) {
	return '1' === (string) get_user_meta( (int) $user_id, PGR_META_CONTACT, true );
}

/** Contact form shown AND usable: switched on, and there is an address to relay to. */
function pgr_contact_active( $user_id ) {
	return pgr_contact_enabled( $user_id ) && '' !== pgr_known_email( $user_id );
}

/** What the credit pages say about the reports (one program for now): year, month and product. Filterable. */
function pgr_credit_defaults() {
	return (array) apply_filters( 'pgr_credit_defaults', array( 'year' => '2026', 'when' => 'December 2026', 'product' => 'IAM System' ) );
}

/**
 * "Authorization in the MCP tools (critical); Device permissions" -> [ {title, critical}, ... ]. Semicolon separated;
 * a trailing "(critical)" or "[critical]" flags the item. A list (JSON) of strings or {title, critical} also works.
 */
function pgr_parse_areas( $v ) {
	$out = array();
	$items = is_array( $v ) ? $v : preg_split( '/\s*;\s*/u', (string) $v, -1, PREG_SPLIT_NO_EMPTY );
	foreach ( $items as $it ) {
		if ( is_array( $it ) ) {
			$title = (string) ( $it['title'] ?? '' );
			$crit  = ! empty( $it['critical'] );
		} else {
			$title = trim( (string) $it );
			$crit  = (bool) preg_match( '/\s*[(\[]\s*critical\s*[)\]]\s*$/i', $title );
			$title = trim( preg_replace( '/\s*[(\[]\s*critical\s*[)\]]\s*$/i', '', $title ) );
		}
		if ( '' !== $title ) {
			$out[] = array( 'title' => $title, 'critical' => $crit );
		}
	}
	return $out;
}

/** The default portrait of a researcher without a photo: an anonymous security-expert illustration in the site's palette. */
function pgr_avatar_url() {
	return get_template_directory_uri() . '/assets/researcher-avatar.svg';
}

const PGR_AVATAR_ALT = 'Anonymous security researcher (no photo provided)';

/** A masked address for logs and test mails: j***@gmail.com. */
function pgr_mask_email( $email ) {
	$email = (string) $email;
	$at    = strrpos( $email, '@' );
	if ( false === $at || $at < 1 ) {
		return '***';
	}
	return substr( $email, 0, 1 ) . '***' . substr( $email, $at );
}

/** The placeholder address of a listing-only researcher (a reserved TLD: nothing can ever be delivered there). */
function pgr_placeholder_email( $slug ) {
	return 'pgr-' . $slug . '@researchers.invalid';
}

/** Slugs a researcher may not take (routes and words that would be confusing under /security-researchers/). */
function pgr_reserved_slugs() {
	return array( 'category', 'page', 'feed', 'admin', 'login', 'new', 'all', 'index', 'search', 'wp-admin', 'wp-json' );
}

/** Explicit slug rule: lower case letters, digits and single hyphens, 2 to 40 characters. */
function pgr_slug_valid( $slug ) {
	return is_string( $slug ) && (bool) preg_match( '/^[a-z0-9]+(-[a-z0-9]+)*$/', $slug ) && strlen( $slug ) >= 2 && strlen( $slug ) <= 40 && ! in_array( $slug, pgr_reserved_slugs(), true );
}

/** A slug suggestion from a credit name (for the preview only; the import never invents a slug). */
function pgr_slug_suggest( $name ) {
	$s = strtolower( preg_replace( '/[^a-z0-9]+/i', '-', (string) $name ) );
	return trim( substr( trim( $s, '-' ), 0, 40 ), '-' );
}

/* ───────────────────────── mail: sink, delivery, hold ───────────────────────── */

/**
 * Where ALL researcher mail goes instead of the real address ('' = nowhere, deliver for real).
 * Default on a test host (test.prospergenics.com and the like): info@martiendejong.nl, so a real
 * researcher's address, imported on the test site, can never receive anything from it.
 * Override with the PGR_MAIL_SINK constant, the pgr_mail_sink option or the pgr_mail_sink filter ('-' = off).
 */
function pgr_mail_sink() {
	$sink = defined( 'PGR_MAIL_SINK' ) ? (string) PGR_MAIL_SINK : (string) get_option( 'pgr_mail_sink', '' );
	if ( '' === $sink ) {
		$host = (string) wp_parse_url( home_url( '/' ), PHP_URL_HOST );
		if ( 0 === strpos( strtolower( $host ), 'test.' ) || false !== strpos( strtolower( $host ), '.test.' ) || in_array( strtolower( $host ), array( 'localhost', '127.0.0.1' ), true ) ) {
			$sink = 'info@martiendejong.nl';
		}
	}
	$sink = (string) apply_filters( 'pgr_mail_sink', $sink );
	return ( '-' !== $sink && is_email( $sink ) ) ? $sink : '';
}

/** The ProsperGenics test inbox: only the default recipient of the mail health check (relayed messages go to nobody else than the researcher). */
function pgr_team_copy_address() {
	$to = defined( 'PGR_TEAM_COPY' ) ? (string) PGR_TEAM_COPY : 'info@martiendejong.nl';
	$to = (string) apply_filters( 'pgr_team_copy_to', $to );
	return is_email( $to ) ? $to : 'info@martiendejong.nl';
}

/** The From address of relayed mail (Martien: info@prospergenics.com). */
function pgr_relay_from() {
	$from = defined( 'PGR_RELAY_FROM' ) ? (string) PGR_RELAY_FROM : 'info@prospergenics.com';
	$from = (string) apply_filters( 'pgr_relay_from', $from );
	return is_email( $from ) ? $from : 'info@prospergenics.com';
}

/**
 * Apply the sink to one outgoing researcher mail. Returns [ to, subject, body ] (the real address is
 * replaced by the sink and masked in the subject, so the person who reads the test mail sees what would have happened).
 */
function pgr_apply_sink( $to, $subject, $body ) {
	$sink = pgr_mail_sink();
	if ( '' === $sink || strtolower( $to ) === strtolower( $sink ) ) {
		return array( $to, $subject, $body );
	}
	return array(
		$sink,
		'[TEST, would go to ' . pgr_mask_email( $to ) . '] ' . $subject,
		"[This is a test site: the mail below was NOT sent to " . pgr_mask_email( $to ) . ". It was redirected to " . $sink . ".]\n\n" . $body,
	);
}

/**
 * Run $fn with every wp_mail() call swallowed (returns true). Creating or updating a user fires the
 * profiles track's "confirm your email" mail on user_register / profile_update; a staff import or an
 * email change must never mail anybody by accident.
 */
function pgr_without_mail( callable $fn ) {
	$hold = function () {
		return true;
	};
	add_filter( 'pre_wp_mail', $hold, 1 );
	try {
		return $fn();
	} finally {
		remove_filter( 'pre_wp_mail', $hold, 1 );
	}
}

/**
 * Send one researcher mail (sink applied, outcome recorded like every platform mail).
 *
 * @param string $from_address Force this From (relay: info@prospergenics.com); '' = the site default.
 * @param string $from_name    Display name for the forced From.
 * @return true|WP_Error
 */
function pgr_send_mail( $to, $subject, $body, $type, $user_id = 0, array $headers = array(), $from_address = '', $from_name = '', $message_id = '' ) {
	list( $to, $subject, $body ) = pgr_apply_sink( $to, $subject, $body );
	if ( '' === $from_address && '' === $message_id ) {
		return prospergenics_profiles_send_mail( $to, $subject, $body, $type, $user_id, $headers );
	}
	// The site's SMTP mu-plugin forces From in phpmailer_init (priority 10); override it later, for this one mail only.
	$force = function ( $phpmailer ) use ( $from_address, $from_name, $message_id ) {
		try {
			if ( '' !== $from_address ) {
				$phpmailer->setFrom( $from_address, $from_name, false );
			}
			if ( '' !== $message_id ) {
				$phpmailer->MessageID = $message_id; // known up front, so the log can name the message the mail server accepted
			}
		} catch ( \Exception $e ) { // keep the default sender: the mail still goes out
			unset( $e );
		}
	};
	add_action( 'phpmailer_init', $force, 99 );
	try {
		return prospergenics_profiles_send_mail( $to, $subject, $body, $type, $user_id, $headers );
	} finally {
		remove_action( 'phpmailer_init', $force, 99 );
	}
}

/* ───────────────────────── import (consent export -> DRAFT profiles) ───────────────────────── */

/** "Credit Name" -> creditname: the key every import column is matched on. */
function pgr_import_key( $k ) {
	return strtolower( preg_replace( '/[^a-z0-9]/i', '', (string) $k ) );
}

/** yes/ja/true/1/y = true, no/nee/false/0/n = false, anything else (unknown, empty) = null. */
function pgr_tri( $v ) {
	if ( true === $v ) {
		return true;
	}
	if ( false === $v ) {
		return false;
	}
	switch ( strtolower( trim( (string) $v ) ) ) {
		case 'yes': case 'ja': case 'true': case '1': case 'y':
			return true;
		case 'no': case 'nee': case 'false': case '0': case 'n':
			return false;
	}
	return null;
}

/** A spreadsheet-safe export prefixes formula-looking cells with an apostrophe (JengoMail does): take it off again. */
function pgr_cell( $v ) {
	if ( is_bool( $v ) ) {
		return $v ? 'yes' : 'no';
	}
	$v = is_scalar( $v ) ? trim( (string) $v ) : '';
	if ( strlen( $v ) > 1 && "'" === $v[0] && false !== strpos( '=+-@', $v[1] ) ) {
		$v = substr( $v, 1 );
	}
	return $v;
}

/**
 * Parse a CSV or JSON export into rows keyed by canonical column name. Understands the JengoMail consent
 * export (columns email,name,creditName,listing,recommendation,call,anonymous,sourceMessageId,note,batchId,updatedAt;
 * JSON { people: [...] }) plus the extra columns this tool needs: slug, creditLine, contact, mode, bio, links, story.
 *
 * @return array{0: array<int,array<string,string>>, 1: string[]} rows, errors
 */
function pgr_import_parse( $text ) {
	$text = (string) $text;
	if ( 0 === strpos( $text, "\xEF\xBB\xBF" ) ) {
		$text = substr( $text, 3 );
	}
	$text = trim( $text );
	if ( '' === $text ) {
		return array( array(), array( 'Nothing to import: the file is empty.' ) );
	}
	$alias = array(
		'creditname' => 'creditname', 'nameaswritten' => 'creditname', 'creditas' => 'creditname',
		'creditline' => 'creditline', 'headline' => 'creditline', 'title' => 'creditline', 'jobtitle' => 'creditline',
		'slug' => 'slug', 'email' => 'email', 'personemail' => 'email', 'name' => 'name',
		'listing' => 'listing', 'anonymous' => 'anonymous', 'contact' => 'contact', 'contactenabled' => 'contact',
		'mode' => 'mode', 'recommendation' => 'recommendation', 'call' => 'call', 'note' => 'note',
		'sourcemessageid' => 'source', 'consentsource' => 'source', 'source' => 'source',
		'bio' => 'bio', 'links' => 'links', 'story' => 'story', 'areas' => 'areas', 'handle' => 'handle',
	);
	$raw = array();
	if ( '{' === $text[0] || '[' === $text[0] ) {
		$j = json_decode( $text, true );
		if ( ! is_array( $j ) ) {
			return array( array(), array( 'The JSON could not be read.' ) );
		}
		if ( isset( $j['people'] ) && is_array( $j['people'] ) ) {
			$j = $j['people'];
		}
		foreach ( $j as $row ) {
			if ( is_array( $row ) ) {
				$raw[] = $row;
			}
		}
	} else {
		$fh = fopen( 'php://temp', 'r+' );
		fwrite( $fh, $text );
		rewind( $fh );
		$header = null;
		while ( false !== ( $cells = fgetcsv( $fh, 0, ',', '"', '' ) ) ) {
			if ( array( null ) === $cells ) {
				continue; // blank line
			}
			if ( null === $header ) {
				$header = array_map( 'pgr_import_key', $cells );
				continue;
			}
			$row = array();
			foreach ( $header as $i => $h ) {
				$row[ $h ] = isset( $cells[ $i ] ) ? $cells[ $i ] : '';
			}
			$raw[] = $row;
		}
		fclose( $fh );
	}
	$rows = array();
	foreach ( $raw as $r ) {
		$row = array();
		foreach ( $r as $k => $v ) {
			$key = $alias[ pgr_import_key( $k ) ] ?? null;
			if ( null !== $key ) {
				$row[ $key ] = ( in_array( $key, array( 'links', 'areas' ), true ) && is_array( $v ) ) ? $v : pgr_cell( $v );
			}
		}
		$rows[] = $row;
	}
	return array( $rows, $rows ? array() : array( 'No rows found.' ) );
}

/** Links from a cell: a JSON array of {label,url} (or of urls), or urls separated by spaces, commas or semicolons. */
function pgr_parse_links( $v ) {
	$out = array();
	if ( is_string( $v ) && '' !== trim( $v ) && in_array( trim( $v )[0], array( '[', '{' ), true ) ) {
		$v = json_decode( $v, true );
	}
	if ( is_array( $v ) ) {
		foreach ( $v as $item ) {
			$out[] = is_array( $item ) ? array( 'label' => (string) ( $item['label'] ?? '' ), 'url' => (string) ( $item['url'] ?? '' ) ) : array( 'label' => '', 'url' => (string) $item );
		}
		return $out;
	}
	foreach ( preg_split( '/[\s;,]+/', (string) $v, -1, PREG_SPLIT_NO_EMPTY ) as $u ) {
		$out[] = array( 'label' => '', 'url' => $u );
	}
	return $out;
}

/**
 * Turn parsed rows into a plan: what would be created, updated or skipped, and why. Pure: the
 * environment (who owns a slug / an address) comes in as callables, so tests need no WordPress.
 *
 * Rules (all from the consent register, "unknown is never a yes"):
 *  - anonymous people never get a profile;
 *  - listing must be an explicit yes;
 *  - the credit name is exactly the creditName column (the mail header name is NOT a credit name);
 *  - the slug is explicit (a suggestion is shown, never used);
 *  - contact stays OFF unless the contact column says yes, and needs the person's address;
 *  - mode account needs the person's address;
 *  - a profile that is already live is never overwritten by an import (it would bypass staff review).
 *
 * @param array{default_story?:string,default_credit_line?:string} $opts
 * @param array{slug_owner:callable,email_owner:callable}           $env slug_owner($slug): null | {uid,researcher,status}; email_owner($email): uid|0
 * @return array<int,array<string,mixed>>
 */
function pgr_import_plan( array $rows, array $opts, array $env ) {
	$story_default = isset( $opts['default_story'] ) ? (string) $opts['default_story'] : '{name} reported security issues and helped us fix them.';
	$line_default  = isset( $opts['default_credit_line'] ) ? (string) $opts['default_credit_line'] : 'Security researcher';
	$seen          = array();
	$plan          = array();
	foreach ( array_values( $rows ) as $i => $r ) {
		$line   = $i + 2; // 1 = header (CSV); good enough as a pointer for JSON too
		$name   = pgse_line( $r['creditname'] ?? '', 80 );
		$slug   = strtolower( trim( (string) ( $r['slug'] ?? '' ) ) );
		$item   = array( 'line' => $line, 'label' => '' !== $name ? $name : ( $r['name'] ?? '(no name)' ), 'slug' => $slug, 'action' => 'skip', 'reason' => '', 'data' => array() );
		$skip   = function ( $why ) use ( &$item ) {
			$item['reason'] = $why;
			return $item;
		};
		if ( true === pgr_tri( $r['anonymous'] ?? '' ) ) {
			$plan[] = $skip( 'Anonymous: an anonymous person never gets a profile.' );
			continue;
		}
		if ( true !== pgr_tri( $r['listing'] ?? '' ) ) {
			$plan[] = $skip( 'No written yes to listing (the answer is no or unknown).' );
			continue;
		}
		if ( '' === $name ) {
			$plan[] = $skip( 'No credit name in the creditName column (the name from the mail header is not a credit name).' );
			continue;
		}
		if ( ! pgr_slug_valid( $slug ) ) {
			$sug    = pgr_slug_suggest( $name );
			$plan[] = $skip( '' === $slug ? 'No slug: add a slug column (suggestion: ' . $sug . ').' : 'Slug "' . $slug . '" is not valid: lower case letters, digits and single hyphens, 2 to 40 characters, not a reserved word.' );
			continue;
		}
		if ( isset( $seen[ $slug ] ) ) {
			$plan[] = $skip( 'Slug "' . $slug . '" is used twice in this file.' );
			continue;
		}
		$seen[ $slug ] = true;

		$email = strtolower( trim( (string) ( $r['email'] ?? '' ) ) );
		if ( '' !== $email && ! is_email( $email ) ) {
			$plan[] = $skip( 'The email address is not valid.' );
			continue;
		}
		$mode = strtolower( trim( (string) ( $r['mode'] ?? '' ) ) );
		$mode = '' === $mode ? 'listing' : $mode;
		if ( ! in_array( $mode, PGR_MODES, true ) ) {
			$plan[] = $skip( 'Mode must be listing or account.' );
			continue;
		}
		$contact = true === pgr_tri( $r['contact'] ?? '' );
		if ( ( $contact || 'account' === $mode ) && '' === $email ) {
			$plan[] = $skip( 'Contact and account mode need the person\'s own address (the email column is empty).' );
			continue;
		}
		$owner  = call_user_func( $env['slug_owner'], $slug );
		$action = 'create';
		if ( $owner ) {
			if ( empty( $owner['researcher'] ) ) {
				$plan[] = $skip( 'The slug "' . $slug . '" belongs to another account that is not a researcher.' );
				continue;
			}
			if ( 'live' === ( $owner['status'] ?? '' ) ) {
				$plan[] = $skip( 'Already live: change it in wp-admin or let the person edit it (an import never overwrites a published profile).' );
				continue;
			}
			$action = 'update';
		}
		if ( 'account' === $mode && '' !== $email ) {
			$other = (int) call_user_func( $env['email_owner'], $email );
			if ( $other && ( ! $owner || (int) $owner['uid'] !== $other ) ) {
				$plan[] = $skip( 'Another account already uses this email address; account mode would collide with it.' );
				continue;
			}
		}
		$story = pgse_str( '' !== (string) ( $r['story'] ?? '' ) ? $r['story'] : str_replace( '{name}', $name, $story_default ), 1500 );
		$item['action'] = $action;
		$item['data']   = array(
			'slug'           => $slug,
			'name'           => $name,
			'credit_line'    => pgse_line( '' !== (string) ( $r['creditline'] ?? '' ) ? $r['creditline'] : $line_default, 90 ),
			'story'          => $story,
			'bio'            => pgse_str( $r['bio'] ?? '', 400 ),
			'links'          => pgr_parse_links( $r['links'] ?? '' ),
			'areas'          => pgr_parse_areas( $r['areas'] ?? '' ),
			'handle'         => pgse_line( $r['handle'] ?? '', 40 ),
			'mode'           => $mode,
			'contact'        => $contact,
			'email'          => $email,
			'consent_source' => pgse_line( $r['source'] ?? '', 200 ),
			'recommendation' => pgr_tri( $r['recommendation'] ?? '' ),
			'call'           => pgr_tri( $r['call'] ?? '' ),
			'note'           => pgse_line( $r['note'] ?? '', 300 ),
		);
		$plan[] = $item;
	}
	return $plan;
}

/** The plan's environment against the real database. */
function pgr_import_env() {
	return array(
		'slug_owner'  => function ( $slug ) {
			$ids = get_users( array( 'meta_key' => '_pg_expert_slug', 'meta_value' => $slug, 'number' => 1, 'fields' => 'ids' ) );
			$uid = $ids ? (int) $ids[0] : 0;
			if ( ! $uid ) {
				$u   = get_user_by( 'login', $slug );
				$uid = $u ? (int) $u->ID : 0;
			}
			if ( ! $uid && function_exists( 'prospergenics_expert_curated_all' ) && isset( prospergenics_expert_curated_all()[ $slug ] ) ) {
				return array( 'uid' => -1, 'researcher' => false, 'status' => 'live' ); // a curated team expert
			}
			return $uid ? array( 'uid' => $uid, 'researcher' => pgse_is_researcher( $uid ), 'status' => pgse_status( $uid ) ) : null;
		},
		'email_owner' => function ( $email ) {
			return (int) email_exists( $email );
		},
	);
}

/**
 * Apply a plan: create (or update) DRAFT researcher profiles. Never approves, never mails. Returns one result per item.
 *
 * @return array<int,array{label:string,slug:string,result:string,uid:int,error:string}>
 */
function pgr_import_apply( array $plan, $source_label = 'import' ) {
	$out = array();
	foreach ( $plan as $it ) {
		$res = array( 'label' => (string) $it['label'], 'slug' => (string) $it['slug'], 'result' => 'skipped', 'uid' => 0, 'error' => (string) $it['reason'] );
		if ( ! in_array( $it['action'], array( 'create', 'update' ), true ) ) {
			$out[] = $res;
			continue;
		}
		$d   = $it['data'];
		$uid = 0;
		if ( 'update' === $it['action'] ) {
			$ids = get_users( array( 'meta_key' => '_pg_expert_slug', 'meta_value' => $d['slug'], 'number' => 1, 'fields' => 'ids' ) );
			$uid = $ids ? (int) $ids[0] : 0;
			if ( $uid ) {
				pgr_without_mail( function () use ( $uid, $d ) {
					wp_update_user( array( 'ID' => $uid, 'display_name' => $d['name'], 'nickname' => $d['name'] ) );
				} );
			}
		}
		if ( ! $uid ) {
			$created = pgr_without_mail( function () use ( $d ) {
				return wp_insert_user( array(
					'user_login'           => 'pgr-' . $d['slug'],
					'user_pass'            => wp_generate_password( 40, true, true ),
					'user_email'           => pgr_placeholder_email( $d['slug'] ),
					'display_name'         => $d['name'],
					'nickname'             => $d['name'],
					'role'                 => 'subscriber',
					'show_admin_bar_front' => 'false',
				) );
			} );
			if ( is_wp_error( $created ) ) {
				$res['result'] = 'failed';
				$res['error']  = $created->get_error_message();
				$out[]         = $res;
				continue;
			}
			$uid = (int) $created;
		}
		// Kind first: from here on the researcher rules (no track record, no "accepting") apply to every write.
		update_user_meta( $uid, PGSE_META_KIND, 'researcher' );
		update_user_meta( $uid, '_pg_expert_slug', $d['slug'] );
		update_user_meta( $uid, PGR_META_MODE, $d['mode'] );
		update_user_meta( $uid, PGR_META_CONTACT, $d['contact'] ? '1' : '0' );
		if ( '' !== $d['email'] ) {
			update_user_meta( $uid, PGR_META_EMAIL, $d['email'] );
		}
		update_user_meta( $uid, PGR_META_CONSENT, wp_slash( wp_json_encode( array(
			'source' => $d['consent_source'], 'recommendation' => $d['recommendation'], 'call' => $d['call'], 'note' => $d['note'], 'imported' => gmdate( 'c' ), 'via' => $source_label,
		) ) ) );
		list( , $errors ) = pgse_save_profile( $uid, array( 'headline' => $d['credit_line'], 'story' => $d['story'], 'bio' => $d['bio'], 'links' => $d['links'], 'areas' => $d['areas'], 'handle' => $d['handle'] ), true );
		if ( $errors ) {
			$res['result'] = 'failed';
			$res['uid']    = $uid;
			$res['error']  = implode( ' ', $errors );
			$out[]         = $res;
			continue;
		}
		if ( 'live' !== pgse_status( $uid ) ) {
			update_user_meta( $uid, '_pg_is_expert', 'draft' ); // a draft, whatever it was before: staff approve separately
		}
		$res['result'] = 'create' === $it['action'] ? 'created' : 'updated';
		$res['uid']    = $uid;
		$res['error']  = '';
		$out[]         = $res;
	}
	return $out;
}

/* ───────────────────────── who can log in ───────────────────────── */

// A listing-only researcher is managed by staff: there is no way to log in, reset a password or use a cookie for that account.
add_filter( 'authenticate', function ( $user ) {
	if ( $user instanceof WP_User && pgse_is_researcher( $user->ID ) && 'account' !== pgr_mode( $user->ID ) ) {
		return new WP_Error( 'pgr_listing_only', 'This profile is managed by ProsperGenics. There is no login for it.' );
	}
	return $user;
}, 100 );

add_filter( 'allow_password_reset', function ( $allow, $user_id ) {
	if ( pgse_is_researcher( $user_id ) && 'account' !== pgr_mode( $user_id ) ) {
		return new WP_Error( 'pgr_listing_only', 'This profile is managed by ProsperGenics.' );
	}
	return $allow;
}, 10, 2 );

add_filter( 'determine_current_user', function ( $user_id ) {
	return $user_id && pgse_is_researcher( $user_id ) && 'account' !== pgr_mode( $user_id ) ? 0 : $user_id;
}, 99 );

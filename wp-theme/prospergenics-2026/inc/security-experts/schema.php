<?php
/**
 * Security experts: the profile shape and its validation (pure rules, no database).
 *
 * One JSON document per expert (user meta _pgse_profile). Every writer (the editor form,
 * the REST endpoint, the MCP tools) goes through pgse_sanitize_profile(), so the limits live
 * in exactly one place. A partial document only touches the keys it contains.
 *
 * Nothing in here can be "verified": certifications, disclosures and the shield are
 * self-declared until staff mark them verified (see data.php, pgse_verified()).
 */

defined( 'ABSPATH' ) || exit;

const PGSE_CATEGORY = 'security';
const PGSE_SEVERITIES = array( 'Critical', 'High', 'Medium', 'Low' );

/** The limits per field: [max length] for strings, [max items] for lists. */
function pgse_limits() {
	return array(
		'headline' => 90, 'location' => 80, 'quote' => 200, 'story' => 1500, 'available' => 120, 'pgp' => 80, 'bio' => 400, 'handle' => 40, 'areas' => 10,
		'languages' => 6, 'links' => 4, 'stats' => 4, 'radar' => 8, 'focus' => 6, 'certs' => 10, 'disclosures' => 15, 'engagements' => 5,
	);
}

/** The keys a writer may send. */
function pgse_profile_keys() {
	return array( 'headline', 'location', 'languages', 'quote', 'story', 'available', 'accepting', 'stats', 'radar', 'focus', 'certs', 'disclosures', 'engagements', 'pgp', 'bio', 'links', 'handle', 'areas' );
}

/** Researcher facts only staff set (what they are credited for): the editor, REST and MCP cannot write these. */
function pgse_researcher_staff_keys() {
	return array( 'areas', 'handle' );
}

/** Profile keys a security RESEARCHER (credit page, not a hired expert) can never set: no track record, no engagements, no "accepting". */
function pgse_researcher_blocked_keys() {
	return array( 'disclosures', 'engagements', 'accepting' );
}

/** An empty profile. */
function pgse_empty_profile() {
	return array(
		'headline' => '', 'location' => '', 'languages' => array(), 'quote' => '', 'story' => '', 'available' => '',
		'accepting' => true, 'stats' => array(), 'radar' => array(), 'focus' => array(), 'certs' => array(),
		'disclosures' => array(), 'engagements' => array(), 'pgp' => '', 'bio' => '', 'links' => array(), 'handle' => '', 'areas' => array(),
	);
}

function pgse_str( $v, $max ) {
	$v = is_scalar( $v ) ? (string) $v : '';
	// Remove real HTML tags only (a tag starts with a letter, "!" or "/"): "<48h" is text, not markup.
	// Output is escaped everywhere regardless; this keeps stored data free of markup.
	$v = preg_replace( '/<\/?[a-z!][^>]*>?/i', '', $v );
	$v = trim( preg_replace( '/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $v ) );
	return mb_substr( $v, 0, $max );
}

/** One-line text field (newlines collapse to spaces). */
function pgse_line( $v, $max ) {
	return pgse_str( preg_replace( '/\s+/u', ' ', is_scalar( $v ) ? (string) $v : '' ), $max );
}

/**
 * Validate a (partial) profile. Returns [ cleaned partial, errors ]. Only keys present in $in
 * come back in the cleaned partial; unknown keys are ignored.
 *
 * @return array{0: array, 1: array<string,string>}
 */
function pgse_sanitize_profile( array $in ) {
	$lim   = pgse_limits();
	$out   = array();
	$err   = array();

	foreach ( array( 'headline', 'location', 'quote', 'available' ) as $k ) {
		if ( array_key_exists( $k, $in ) ) {
			$out[ $k ] = pgse_line( $in[ $k ], $lim[ $k ] );
		}
	}
	if ( array_key_exists( 'story', $in ) ) {
		$out['story'] = pgse_str( $in['story'], $lim['story'] );
	}
	if ( array_key_exists( 'bio', $in ) ) {
		$out['bio'] = pgse_str( $in['bio'], $lim['bio'] );
	}
	if ( array_key_exists( 'handle', $in ) ) {
		$out['handle'] = pgse_line( $in['handle'], $lim['handle'] );
	}
	if ( array_key_exists( 'areas', $in ) ) {
		// What the person is credited for: a title (no technical detail) and an optional "critical" flag.
		$rows = array();
		foreach ( array_slice( is_array( $in['areas'] ) ? $in['areas'] : array(), 0, $lim['areas'] ) as $row ) {
			$row   = is_array( $row ) ? $row : array( 'title' => $row );
			$title = pgse_line( isset( $row['title'] ) ? $row['title'] : '', 90 );
			if ( '' !== $title ) {
				$rows[] = array( 'title' => $title, 'critical' => ! empty( $row['critical'] ) && filter_var( $row['critical'], FILTER_VALIDATE_BOOLEAN ) );
			}
		}
		$out['areas'] = $rows;
	}
	if ( array_key_exists( 'links', $in ) ) {
		$rows = array();
		foreach ( array_slice( is_array( $in['links'] ) ? $in['links'] : array(), 0, $lim['links'] ) as $row ) {
			$row = is_array( $row ) ? $row : array();
			$url = trim( (string) ( isset( $row['url'] ) && is_scalar( $row['url'] ) ? $row['url'] : '' ) );
			if ( '' === $url ) {
				continue;
			}
			// Only plain http(s) URLs: no javascript:, data:, mailto: (an email address must never be published through a link).
			if ( ! preg_match( '#^https?://[^\s<>"\']+$#i', $url ) || ! filter_var( $url, FILTER_VALIDATE_URL ) || mb_strlen( $url ) > 200 ) {
				$err['links'] = 'Links must be full web addresses starting with http:// or https://.';
				continue;
			}
			$label = pgse_line( isset( $row['label'] ) ? $row['label'] : '', 40 );
			$rows[] = array( 'label' => '' !== $label ? $label : preg_replace( '#^https?://(www\.)?#i', '', $url ), 'url' => $url );
		}
		if ( empty( $err['links'] ) ) {
			$out['links'] = $rows;
		}
	}
	if ( array_key_exists( 'accepting', $in ) ) {
		$out['accepting'] = filter_var( $in['accepting'], FILTER_VALIDATE_BOOLEAN );
	}
	if ( array_key_exists( 'pgp', $in ) ) {
		$pgp = strtoupper( preg_replace( '/\s+/', ' ', trim( (string) $in['pgp'] ) ) );
		if ( '' !== $pgp && ! preg_match( '/^[0-9A-F ]{16,80}$/', $pgp ) ) {
			$err['pgp'] = 'A PGP fingerprint is hexadecimal (0-9, A-F), 16 to 80 characters.';
		} else {
			$out['pgp'] = $pgp;
		}
	}
	if ( array_key_exists( 'languages', $in ) ) {
		$list = is_array( $in['languages'] ) ? $in['languages'] : explode( ',', (string) $in['languages'] );
		$out['languages'] = array_slice( array_values( array_filter( array_map( function ( $l ) {
			return pgse_line( $l, 30 );
		}, $list ) ) ), 0, $lim['languages'] );
	}

	$lists = array(
		'stats'       => array( 'value' => 12, 'label' => 40 ),
		'focus'       => array( 'title' => 60, 'text' => 300 ),
		'certs'       => array( 'name' => 40, 'issuer' => 60 ),
		'engagements' => array( 'title' => 60, 'when' => 40, 'text' => 250 ),
	);
	foreach ( $lists as $key => $fields ) {
		if ( ! array_key_exists( $key, $in ) ) {
			continue;
		}
		$rows = array();
		foreach ( array_slice( is_array( $in[ $key ] ) ? $in[ $key ] : array(), 0, $lim[ $key ] ) as $row ) {
			$row   = is_array( $row ) ? $row : array();
			$clean = array();
			foreach ( $fields as $f => $max ) {
				$clean[ $f ] = pgse_line( isset( $row[ $f ] ) ? $row[ $f ] : '', $max );
			}
			if ( '' !== reset( $clean ) ) { // the first field is the one that makes a row real
				$rows[] = $clean;
			}
		}
		$out[ $key ] = $rows;
	}

	if ( array_key_exists( 'radar', $in ) ) {
		$rows = array();
		foreach ( array_slice( is_array( $in['radar'] ) ? $in['radar'] : array(), 0, $lim['radar'] ) as $row ) {
			$row  = is_array( $row ) ? $row : array();
			$name = pgse_line( isset( $row['name'] ) ? $row['name'] : '', 30 );
			if ( '' === $name ) {
				continue;
			}
			$rows[] = array( 'name' => $name, 'value' => max( 0, min( 100, (int) ( isset( $row['value'] ) ? $row['value'] : 0 ) ) ) );
		}
		if ( $rows && count( $rows ) < 3 ) {
			$err['radar'] = 'A focus radar needs at least 3 areas (or leave it empty).';
		} else {
			$out['radar'] = $rows;
		}
	}

	if ( array_key_exists( 'disclosures', $in ) ) {
		$rows = array();
		foreach ( array_slice( is_array( $in['disclosures'] ) ? $in['disclosures'] : array(), 0, $lim['disclosures'] ) as $row ) {
			$row   = is_array( $row ) ? $row : array();
			$title = pgse_line( isset( $row['title'] ) ? $row['title'] : '', 120 );
			if ( '' === $title ) {
				continue;
			}
			$year = preg_match( '/^(19|20)\d\d$/', (string) ( isset( $row['year'] ) ? $row['year'] : '' ) ) ? (string) $row['year'] : '';
			$sev  = isset( $row['severity'] ) && in_array( $row['severity'], PGSE_SEVERITIES, true ) ? $row['severity'] : 'Medium';
			$rows[] = array( 'year' => $year, 'title' => $title, 'text' => pgse_line( isset( $row['text'] ) ? $row['text'] : '', 200 ), 'severity' => $sev );
		}
		$out['disclosures'] = $rows;
	}

	return array( $out, $err );
}

/** What an expert must have filled in before the profile can go to review. */
function pgse_missing_for_review( array $profile, $kind = 'expert' ) {
	$missing = array();
	if ( 'researcher' === $kind ) {
		// A credit page needs the credit line (headline) and the credit text (story), nothing else.
		foreach ( array( 'headline' => 'the credit line (headline)', 'story' => 'the credit text' ) as $k => $label ) {
			if ( '' === trim( (string) ( isset( $profile[ $k ] ) ? $profile[ $k ] : '' ) ) ) {
				$missing[] = $label;
			}
		}
		return $missing;
	}
	foreach ( array( 'headline' => 'a headline', 'story' => 'your story', 'quote' => 'a one-line quote' ) as $k => $label ) {
		if ( '' === trim( (string) ( isset( $profile[ $k ] ) ? $profile[ $k ] : '' ) ) ) {
			$missing[] = $label;
		}
	}
	if ( empty( $profile['focus'] ) ) {
		$missing[] = 'at least one focus area';
	}
	if ( empty( $profile['engagements'] ) ) {
		$missing[] = 'at least one way to work together';
	}
	return $missing;
}

/** Validate a visitor's engagement request. Returns [ clean, errors ]. */
function pgse_sanitize_request( array $in, $kind = 'expert' ) {
	$err   = array();
	$clean = array(
		'name'      => pgse_line( isset( $in['name'] ) ? $in['name'] : '', 80 ),
		'email'     => isset( $in['email'] ) ? trim( (string) $in['email'] ) : '',
		'company'   => pgse_line( isset( $in['company'] ) ? $in['company'] : '', 100 ),
		'type'      => pgse_line( isset( $in['type'] ) ? $in['type'] : '', 60 ),
		'timeframe' => pgse_line( isset( $in['timeframe'] ) ? $in['timeframe'] : '', 60 ),
		'message'   => pgse_str( isset( $in['message'] ) ? $in['message'] : '', 2000 ),
	);
	if ( '' === $clean['name'] ) {
		$err['name'] = 'Please tell us your name.';
	}
	if ( ! is_email( $clean['email'] ) ) {
		$err['email'] = 'Please enter a valid email address.';
	}
	if ( mb_strlen( $clean['message'] ) < 20 ) {
		$err['message'] = 'Please describe what you need in a few sentences (at least 20 characters).';
	}
	if ( empty( $in['consent'] ) ) {
		$err['consent'] = 'researcher' === $kind
			? 'Please agree that your message and email address are shared with this person.'
			: 'Please agree that your request is shared with this expert.';
	}
	return array( $clean, $err );
}

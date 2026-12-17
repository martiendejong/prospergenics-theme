<?php
/**
 * /people/: everyone who has a profile on ProsperGenics, in one list.
 *
 * The other lists of people are subsets of this one: /experts/ (the experts), /security-researchers/
 * (the credited researchers) and /community/ (the stories). So a person with a profile is always here:
 *
 *   - the team and community profiles of inc/people.json (/people/<slug>/, static pages);
 *   - every approved expert (/experts/<slug>/), the security experts among them;
 *   - every credited security researcher (/security-researchers/<slug>/);
 *   - every member whose /in/<slug>/ profile is public (public, verified, filled in enough: the same
 *     test as the sitemap, prospergenics_profiles_is_indexable()).
 *
 * One person is one card: a user who is both an expert and linked to a team profile (user meta
 * _pg_people_slug) is shown once, as the team profile. Private, hidden, draft and in-review profiles
 * are not here; nobody is made visible by this list.
 *
 * /people/ is a real folder on the server (it holds the static profiles), so Apache answers it before
 * WordPress. people/index.php (written by people/build-profiles.py, uploaded by the deploy) hands
 * the request to WordPress, which serves it here.
 */

defined( 'ABSPATH' ) || exit;

const PROSPERGENICS_PEOPLE_REWRITE_VERSION = '1';
/** Most public member profiles that are put on the list (the rest stay on /find/). */
const PROSPERGENICS_PEOPLE_MEMBERS_MAX = 500;

add_action( 'init', function () {
	add_rewrite_rule( '^people/?$', 'index.php?pg_people_page=list', 'top' );
	if ( get_option( '_pg_people_rewrite_version' ) !== PROSPERGENICS_PEOPLE_REWRITE_VERSION ) {
		flush_rewrite_rules( false );
		update_option( '_pg_people_rewrite_version', PROSPERGENICS_PEOPLE_REWRITE_VERSION );
	}
} );
add_action( 'after_switch_theme', function () {
	delete_option( '_pg_people_rewrite_version' );
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'pg_people_page';
	return $vars;
} );

// Skip the blog query behind the page.
add_filter( 'posts_pre_query', function ( $posts, $query ) {
	if ( $query->is_main_query() && 'list' === (string) $query->get( 'pg_people_page' ) ) {
		$query->found_posts   = 0;
		$query->max_num_pages = 0;
		return array();
	}
	return $posts;
}, 10, 2 );

// The cards and hero are styled by the experts directory's stylesheet (the same cards).
add_action( 'wp_head', function () {
	if ( 'list' === (string) get_query_var( 'pg_people_page' ) ) {
		$f = get_template_directory() . '/assets/experts-directory.css';
		echo '<link rel="stylesheet" href="' . esc_url( get_template_directory_uri() . '/assets/experts-directory.css?ver=' . ( file_exists( $f ) ? filemtime( $f ) : '1' ) ) . '" />' . "
";
	}
} );

add_action( 'template_redirect', function () {
	if ( 'list' !== (string) get_query_var( 'pg_people_page' ) ) {
		return;
	}
	global $wp_query;
	$wp_query->is_home = false;
	$wp_query->is_404  = false;
	status_header( 200 );
	include get_template_directory() . '/pg-people.php';
	exit;
}, 9 );

/**
 * How relevant a card is to a visitor of /people/ (pure): the people who lead or founded ProsperGenics,
 * then those with a photo (a profile that is finished), then the team, then experts. Ties go A to Z.
 */
function prospergenics_people_relevance( array $card ) {
	$score = 0;
	if ( preg_match( '/\b(founder|founding|co-founder|director|leadership)\b/i', isset( $card['role'] ) ? (string) $card['role'] : '' ) ) {
		$score += 100;
	}
	if ( ! empty( $card['img'] ) ) {
		$score += 20;
	}
	$kinds = isset( $card['kinds'] ) ? (array) $card['kinds'] : array();
	if ( in_array( 'team', $kinds, true ) ) {
		$score += 10;
	}
	if ( in_array( 'expert', $kinds, true ) ) {
		$score += 5;
	}
	return $score;
}

/**
 * Merge the sources into the list (pure).
 *
 * @param array[] $curated The team profiles, in the order they are shown: each with slug, name, role,
 *                         quote, img, pos, expertises, url and optional kinds / user_id.
 * @param array[] $others  Everybody else, in priority order (experts, researchers, members): each with
 *                         user_id, name, role, url, kinds and the same card keys.
 * @return array[] everybody once, the most relevant first (prospergenics_people_relevance()), ties A to Z
 */
function prospergenics_people_merge( array $curated, array $others ) {
	$out      = array();
	$seen_ids = array();
	$seen_url = array();
	foreach ( $curated as $c ) {
		$out[]               = $c;
		$seen_url[ $c['url'] ] = true;
		if ( ! empty( $c['user_id'] ) ) {
			$seen_ids[ (int) $c['user_id'] ] = true;
		}
	}
	$rest = array();
	foreach ( $others as $o ) {
		$uid = isset( $o['user_id'] ) ? (int) $o['user_id'] : 0;
		if ( ( $uid && isset( $seen_ids[ $uid ] ) ) || isset( $seen_url[ $o['url'] ] ) ) {
			continue; // already listed (as a team profile, or by a source of higher priority)
		}
		if ( $uid ) {
			$seen_ids[ $uid ] = true;
		}
		$seen_url[ $o['url'] ] = true;
		$rest[]                = $o;
	}
	$all = array_merge( $out, $rest );
	usort( $all, function ( $a, $b ) {
		$d = prospergenics_people_relevance( $b ) - prospergenics_people_relevance( $a );
		return 0 !== $d ? $d : strcasecmp( (string) $a['name'], (string) $b['name'] );
	} );
	return $all;
}

/** The team profiles of people.json as cards (all of them: a profile is a profile, the old "members" flag no longer hides one). */
function prospergenics_people_curated_cards() {
	$people = function_exists( 'prospergenics_2026_people' ) ? prospergenics_2026_people() : array();
	$linked = array(); // team slug => user id of the account linked to it
	foreach ( (array) get_users( array( 'meta_key' => '_pg_people_slug', 'fields' => array( 'ID' ) ) ) as $u ) {
		$s = (string) get_user_meta( (int) $u->ID, '_pg_people_slug', true );
		if ( '' !== $s ) {
			$linked[ $s ] = (int) $u->ID;
		}
	}
	$out = array();
	foreach ( (array) $people as $slug => $p ) {
		if ( ! is_array( $p ) || empty( $p['name'] ) ) {
			continue;
		}
		$out[] = array(
			'slug'       => (string) $slug,
			'name'       => (string) $p['name'],
			'role'       => isset( $p['role'] ) ? (string) $p['role'] : '',
			'quote'      => isset( $p['quote'] ) ? (string) $p['quote'] : '',
			'img'        => isset( $p['img'] ) ? (string) $p['img'] : '',
			'pos'        => isset( $p['pos'] ) ? (string) $p['pos'] : 'center',
			'expertises' => isset( $p['expertises'] ) ? (array) $p['expertises'] : array(),
			'url'        => home_url( '/people/' . $slug . '/' ),
			'kinds'      => ! empty( $p['expert_categories'] ) ? array( 'team', 'expert' ) : array( 'team' ),
			'user_id'    => isset( $linked[ $slug ] ) ? $linked[ $slug ] : 0,
		);
	}
	return $out;
}

/** The approved experts (security experts among them) and the credited researchers, as cards. */
function prospergenics_people_expert_cards() {
	$out = array();
	if ( function_exists( 'prospergenics_experts_all' ) ) {
		foreach ( prospergenics_experts_all() as $slug => $e ) {
			if ( 'user' !== $e['type'] ) {
				continue; // the curated experts are team profiles, listed above
			}
			$security = in_array( 'security', (array) $e['categories'], true );
			$e['kinds']      = $security ? array( 'expert', 'security' ) : array( 'expert' );
			$e['kind_label'] = $security ? 'Security expert' : 'Expert';
			$out[]           = $e;
		}
	}
	if ( function_exists( 'pgr_public_researchers' ) ) {
		foreach ( pgr_public_researchers() as $slug => $r ) {
			$out[] = array(
				'slug'       => (string) $slug,
				'name'       => (string) $r['name'],
				'role'       => (string) $r['role'],
				'quote'      => '',
				'img'        => '',
				'photo_url'  => (string) $r['photo_url'],
				'photo_alt'  => isset( $r['photo_alt'] ) ? (string) $r['photo_alt'] : '',
				'pos'        => 'center',
				'expertises' => (array) $r['chips'],
				'url'        => (string) $r['url'],
				'kinds'      => array( 'researcher', 'security' ),
				'kind_label' => 'Security researcher',
				'user_id'    => isset( $r['user_id'] ) ? (int) $r['user_id'] : 0,
			);
		}
	}
	return $out;
}

/** Members whose /in/ profile is public, as cards (only what the profile shows to everybody). */
function prospergenics_people_member_cards() {
	$out = array();
	if ( ! function_exists( 'prospergenics_profiles_is_indexable' ) ) {
		return $out;
	}
	$ids = get_users( array(
		'fields'      => 'ID',
		'number'      => PROSPERGENICS_PEOPLE_MEMBERS_MAX,
		'count_total' => false,
		'orderby'     => 'ID',
		'meta_query'  => array( array( 'key' => '_pg_profiles_slug', 'compare' => 'EXISTS' ) ),
	) );
	foreach ( $ids as $id ) {
		$id = (int) $id;
		if ( ! prospergenics_profiles_is_indexable( $id ) ) {
			continue;
		}
		$d = prospergenics_profiles_public_data( $id, 0 ); // as a visitor: nothing a visitor may not see
		if ( empty( $d['name'] ) ) {
			continue;
		}
		$out[] = array(
			'slug'       => (string) $d['slug'],
			'name'       => (string) $d['name'],
			'role'       => (string) ( isset( $d['headline'] ) ? $d['headline'] : '' ),
			'quote'      => '',
			'img'        => '',
			'photo_url'  => (string) ( isset( $d['photo'] ) ? $d['photo'] : '' ),
			'pos'        => 'center',
			'expertises' => array(),
			'url'        => (string) $d['url'],
			'kinds'      => array( 'member' ),
			'kind_label' => '',
			'user_id'    => $id,
		);
	}
	return $out;
}

/** The whole list: team profiles first, then everybody else A to Z. */
function prospergenics_people_all() {
	return prospergenics_people_merge(
		prospergenics_people_curated_cards(),
		array_merge( prospergenics_people_expert_cards(), prospergenics_people_member_cards() )
	);
}

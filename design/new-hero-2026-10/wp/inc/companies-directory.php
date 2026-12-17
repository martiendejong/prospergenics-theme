<?php
/**
 * /companies/: the partner organisations (pg_company_profile posts, inc/company-admins.php), grouped by
 * kind (Partners, Member companies, Other organisations), the way /people/ groups people. The route is
 * rewritten to a query var and served by pg-companies.php; /companies/<slug>/ stays the post itself.
 */

defined( 'ABSPATH' ) || exit;

const PROSPERGENICS_COMPANIES_REWRITE_VERSION = '1';

add_action( 'init', function () {
	add_rewrite_rule( '^companies/?$', 'index.php?pg_companies_page=list', 'top' );
	if ( get_option( '_pg_companies_rewrite_version' ) !== PROSPERGENICS_COMPANIES_REWRITE_VERSION ) {
		flush_rewrite_rules( false );
		update_option( '_pg_companies_rewrite_version', PROSPERGENICS_COMPANIES_REWRITE_VERSION );
	}
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'pg_companies_page';
	return $vars;
} );

// Skip the blog query behind the page.
add_filter( 'posts_pre_query', function ( $posts, $query ) {
	if ( $query->is_main_query() && 'list' === (string) $query->get( 'pg_companies_page' ) ) {
		$query->found_posts   = 0;
		$query->max_num_pages = 0;
		return array();
	}
	return $posts;
}, 10, 2 );

// The cards and hero are styled by the experts directory's stylesheet (the same cards).
add_action( 'wp_head', function () {
	if ( 'list' === (string) get_query_var( 'pg_companies_page' ) ) {
		$f = get_template_directory() . '/assets/experts-directory.css';
		echo '<link rel="stylesheet" href="' . esc_url( get_template_directory_uri() . '/assets/experts-directory.css?ver=' . ( file_exists( $f ) ? filemtime( $f ) : '1' ) ) . '" />' . "\n";
	}
} );

add_action( 'template_redirect', function () {
	if ( 'list' !== (string) get_query_var( 'pg_companies_page' ) ) {
		return;
	}
	global $wp_query;
	$wp_query->is_home = false;
	$wp_query->is_404  = false;
	status_header( 200 );
	include get_template_directory() . '/pg-companies.php';
	exit;
}, 9 );

// A company page is styled like a project page: the section and card styles of the profiles and projects.
add_action( 'wp_enqueue_scripts', function () {
	if ( ! is_singular( 'pg_company_profile' ) ) {
		return;
	}
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	foreach ( array( 'profiles', 'projects' ) as $name ) {
		$rel = '/assets/platform/' . $name . '.css';
		if ( file_exists( $dir . $rel ) ) {
			wp_enqueue_style( 'pg-' . $name, $uri . $rel, array(), (string) filemtime( $dir . $rel ) );
		}
	}
} );

/** The published organisations as cards, grouped by kind: array( kind => array( card, ... ) ), A to Z, only kinds that have one (pure of the posts it is given). */
function prospergenics_companies_grouped( array $posts ) {
	$kinds   = pgc_kinds();
	$grouped = array();
	foreach ( $posts as $p ) {
		$f    = pgc_fields( $p->ID );
		$kind = isset( $kinds[ $f['kind'] ] ) ? $f['kind'] : 'partner';
		$logo = pgc_logo_url( $p );
		$card = array(
			'slug'       => $p->post_name,
			'name'       => get_the_title( $p ),
			'role'       => '' !== $f['tagline'] ? $f['tagline'] : $f['location'],
			'expertises' => array_values( $f['expertises'] ),
			'url'        => get_permalink( $p ),
			'kinds'      => array( $kind ),
			'kind_label' => $kinds[ $kind ][1],
			'max_chips'  => 3,
		);
		if ( '' !== $logo ) {
			$card['photo_url']   = $logo;
			$card['photo_alt']   = get_the_title( $p ) . ' logo';
			$card['photo_style'] = 'object-fit:contain;padding:36px;background:#fff;';
		}
		$grouped[ $kind ][] = $card;
	}
	$out = array();
	foreach ( array_keys( $kinds ) as $k ) {
		if ( ! empty( $grouped[ $k ] ) ) {
			usort( $grouped[ $k ], function ( $a, $b ) {
				return strcasecmp( (string) $a['name'], (string) $b['name'] );
			} );
			$out[ $k ] = $grouped[ $k ];
		}
	}
	return $out;
}

<?php
/**
 * Security researchers: public pages.
 *
 *   /security-researchers/          one card per credited researcher, each linking to their page
 *   /security-researchers/{slug}/   the credit page (pgse_output_profile, kind = researcher)
 *   /security-researchers/join/     the account invitation landing page (researcher-contact.php)
 *
 * Only APPROVED profiles appear (pgse_public() reads users whose _pg_is_expert is '1'); a draft or a
 * profile in review is a 404, and an anonymous person has no profile at all, so cannot be listed.
 * Names, credit lines and links only: never an email address, never technical details.
 */

defined( 'ABSPATH' ) || exit;

const PGR_REWRITE_VERSION = '1';

add_action( 'init', function () {
	add_rewrite_rule( '^security-researchers/join/?$', 'index.php?pg_researchers_page=join', 'top' );
	add_rewrite_rule( '^security-researchers/([^/]+)/?$', 'index.php?pg_researcher=$matches[1]', 'top' );
	add_rewrite_rule( '^security-researchers/?$', 'index.php?pg_researchers_page=index', 'top' );
	if ( get_option( '_pgr_rewrite_version' ) !== PGR_REWRITE_VERSION ) {
		flush_rewrite_rules( false );
		update_option( '_pgr_rewrite_version', PGR_REWRITE_VERSION );
	}
} );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'pg_researchers_page';
	$vars[] = 'pg_researcher';
	return $vars;
} );

/** 'index' | 'join' | 'profile' | '' for the current request. */
function pgr_route() {
	if ( '' !== (string) get_query_var( 'pg_researcher' ) ) {
		return 'profile';
	}
	$p = (string) get_query_var( 'pg_researchers_page' );
	return in_array( $p, array( 'index', 'join' ), true ) ? $p : '';
}

// Skip the blog query behind these pages (same as the experts pages).
add_filter( 'posts_pre_query', function ( $posts, $query ) {
	if ( $query->is_main_query() && ( '' !== (string) $query->get( 'pg_researcher' ) || '' !== (string) $query->get( 'pg_researchers_page' ) ) ) {
		$query->found_posts   = 0;
		$query->max_num_pages = 0;
		return array();
	}
	return $posts;
}, 10, 2 );

/**
 * The approved researchers, as cards: name, credit line, url. Pure data (no email, no meta beyond the public view model).
 *
 * @return array<int,array{slug:string,name:string,role:string,url:string,photo_url:string}>
 */
function pgr_public_researchers() {
	$out = array();
	foreach ( prospergenics_expert_users_all() as $slug => $user ) {
		if ( ! pgse_is_researcher( $user->ID ) ) {
			continue;
		}
		$e = pgse_public( $slug );
		if ( ! $e || 'researcher' !== $e['kind'] ) {
			continue;
		}
		$out[ $slug ] = array( 'slug' => $slug, 'name' => $e['name'], 'role' => $e['headline'], 'url' => $e['url'], 'photo_url' => $e['photo'] ? $e['photo'] : pgr_avatar_url(), 'photo_alt' => $e['photo'] ? $e['name'] : PGR_AVATAR_ALT, 'photo_style' => $e['photo'] ? null : 'object-fit:contain;background:linear-gradient(150deg,#22a65a,#86e0a6)' );
	}
	uasort( $out, function ( $a, $b ) {
		return strcasecmp( $a['name'], $b['name'] );
	} );
	return $out;
}

/** One card (the directory's card markup, reused). */
function pgr_card_html( array $r ) {
	return prospergenics_expert_card( array(
		'type' => 'user', 'slug' => $r['slug'], 'name' => $r['name'], 'role' => $r['role'], 'quote' => '', 'img' => '', 'photo_url' => $r['photo_url'], 'photo_alt' => $r['photo_alt'], 'photo_style' => $r['photo_style'],
		'pos' => 'center', 'expertises' => array(), 'categories' => array(), 'bio' => '', 'links' => array(), 'trainings' => array(), 'url' => $r['url'],
	) );
}

add_action( 'template_redirect', function () {
	$route = pgr_route();
	if ( '' === $route ) {
		return;
	}
	global $wp_query;
	$wp_query->is_home = false;
	$wp_query->is_404  = false;
	if ( 'join' === $route ) {
		pgr_serve_join(); // exits
	}
	if ( 'profile' === $route ) {
		$slug = sanitize_title( (string) get_query_var( 'pg_researcher' ) );
		$e    = $slug ? pgse_public( $slug ) : null;
		if ( ! $e || 'researcher' !== $e['kind'] ) {
			$wp_query->is_404 = true;
			status_header( 404 );
			get_template_part( '404' );
			exit;
		}
		status_header( 200 );
		pgse_output_profile( $e );
		exit;
	}
	// index
	status_header( 200 );
	$cards = pgr_public_researchers();
	add_filter( 'pre_get_document_title', function () {
		return 'Security researchers · ProsperGenics';
	} );
	add_action( 'wp_head', function () {
		$f = get_template_directory() . '/assets/experts-directory.css';
		echo '<link rel="stylesheet" href="' . esc_url( get_template_directory_uri() . '/assets/experts-directory.css?ver=' . ( file_exists( $f ) ? filemtime( $f ) : '1' ) ) . '" />' . "\n";
	} );
	get_template_part( 'header' );
	echo pgr_index_html( $cards ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
	get_template_part( 'footer' );
	exit;
} );

/** The researchers page. Pure given the cards. */
function pgr_index_html( array $cards ) {
	$h = '<main id="main" class="pg-inner"><section class="l-hero l-hero--experts"><div class="wrap">'
		. '<p class="eyebrow"><span class="dot"></span>Security researchers</p>'
		. '<h1>Security <span class="accent">researchers</span></h1>'
		. '<p class="lede">People who found security issues in our systems, told us responsibly and helped us fix them. They are credited here under the name they asked for.</p>'
		. '</div></section><section class="l-list"><div class="wrap">';
	if ( $cards ) {
		$h .= '<div class="grid">';
		foreach ( $cards as $r ) {
			$h .= pgr_card_html( $r );
		}
		$h .= '</div>';
	} else {
		$h .= '<p>No researchers are listed yet.</p>';
	}
	return $h . '<p style="margin-top:2.5rem;opacity:.75;max-width:46rem">Found something? Tell us through <a href="' . esc_url( home_url( '/.well-known/security.txt' ) ) . '">our security contact</a>. We thank everyone who reports in good faith; we list only people who agreed in writing.</p></div></section></main>';
}

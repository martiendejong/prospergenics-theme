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
 * The approved researchers, as cards: name (with handle), credit line, area chips, contact marker, url. No email, no meta beyond the public view model.
 *
 * @return array<int,array<string,mixed>>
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
		$out[ $slug ] = array(
			'user_id' => (int) $user->ID, 'slug' => $slug, 'name' => $e['name'] . ( ! empty( $e['handle'] ) ? ' (' . $e['handle'] . ')' : '' ), 'role' => $e['headline'], 'url' => $e['url'],
			'photo_url' => $e['photo'] ? $e['photo'] : pgr_avatar_url(), 'photo_alt' => $e['photo'] ? $e['name'] : PGR_AVATAR_ALT,
			'chips' => array_column( $e['areas'], 'title' ), 'contact' => ! empty( $e['contact'] ),
		);
	}
	uasort( $out, function ( $a, $b ) {
		return strcasecmp( $a['name'], $b['name'] );
	} );
	return $out;
}

/** One card (the directory's card markup, reused): up to 4 area chips, "Contact available" only where contact is on. */
function pgr_card_html( array $r ) {
	return prospergenics_expert_card( array(
		'type' => 'user', 'slug' => $r['slug'], 'name' => $r['name'], 'role' => $r['role'], 'quote' => '', 'img' => '', 'photo_url' => $r['photo_url'], 'photo_alt' => $r['photo_alt'],
		'pos' => 'center', 'expertises' => $r['chips'], 'max_chips' => 4, 'categories' => array(), 'bio' => '', 'links' => array(), 'trainings' => array(), 'url' => $r['url'],
		'card_class' => 'pcard--researcher', 'badge' => ! empty( $r['contact'] ) ? 'Contact available' : '',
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
	add_filter( 'prospergenics_2026_route_meta', function () {
		return array(
			'title'       => 'Security researchers · ProsperGenics',
			'description' => 'The security researchers who examined our products and reported issues to us privately. We thank them here, with credit.',
			'path'        => '/security-researchers/',
		);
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

/** The researchers page, as in the approved mockup. Pure given the cards. */
function pgr_index_html( array $cards ) {
	$cd = pgr_credit_defaults();
	$n  = count( $cards );
	$h  = '<main id="main" class="pg-inner"><section class="l-hero l-hero--experts"><div class="wrap">'
		. '<p class="eyebrow"><span class="dot"></span>Security researchers</p>'
		. '<h1>Security <span class="accent">researchers</span></h1>'
		. '<p class="lede">In ' . esc_html( $cd['when'] ) . ' researchers examined ' . esc_html( $cd['product'] ) . ' and reported security issues to us privately. We thank everyone who helped, and list here those who asked to be credited.</p>'
		. ( $n ? '<p class="meta-line"><span><b>' . (int) $n . '</b> credited researcher' . ( 1 === $n ? '' : 's' ) . '</span><span><b>Product:</b> ' . esc_html( $cd['product'] ) . '</span><span><b>Reported:</b> ' . esc_html( $cd['when'] ) . '</span></p>' : '' )
		. '</div></section><section class="l-list"><div class="wrap">';
	if ( $cards ) {
		$h .= '<div class="grid grid--researchers">';
		foreach ( $cards as $r ) {
			$h .= pgr_card_html( $r );
		}
		$h .= '</div><p class="thanks">And several others who prefer to stay anonymous: thank you.</p>';
	} else {
		$h .= '<p>No researchers are listed yet.</p>';
	}
	return $h . '<div class="report"><div><h2>Found a security <span class="accent">issue?</span></h2><p>Report it privately and we will look at it. Please do not publish details before we have had the chance to fix it.</p></div>'
		. '<a class="btn btn-primary" href="mailto:info@martiendejong.nl">Report it to info@martiendejong.nl</a></div></div></section></main>';
}

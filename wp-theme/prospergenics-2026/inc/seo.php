<?php
/**
 * SEO layer for the 2026 theme (docs/AUDIT-2026-10.md, C2).
 *
 * The production theme's SEO work (titles, sharing tags, Organization schema) never came across
 * to the 2026 redesign. This restores it, written for the redesign's own positioning (the About
 * page copy, task 4895), not the older "done-for-you agentic AI team" wording. The organisation
 * description itself is defined once, in inc/site-chrome/organisation.json (audit CON-13).
 *
 * Meta descriptions and Open Graph / Twitter tags are only printed when no SEO plugin is
 * active, so a plugin like Yoast stays in charge when it is installed and nothing is
 * printed twice. JSON-LD always prints (it uses its own @id values, as production did).
 */

defined( 'ABSPATH' ) || exit;

/**
 * Hosts that may be indexed by search engines. Everything else (test.prospergenics.com, the
 * lessy.prospergenics.com sandbox, local copies) gets noindex, so a staging copy can never
 * compete with the real site in Google.
 */
function prospergenics_2026_is_production_host( $host ) {
    $hosts = apply_filters( 'prospergenics_2026_production_hosts', array( 'prospergenics.com', 'www.prospergenics.com' ) );
    return in_array( strtolower( (string) $host ), $hosts, true );
}

function prospergenics_2026_site_is_production() {
    return prospergenics_2026_is_production_host( parse_url( home_url(), PHP_URL_HOST ) );
}

add_filter( 'wp_robots', function ( $robots ) {
    if ( ! prospergenics_2026_site_is_production() ) {
        $robots['noindex']  = true;
        $robots['nofollow'] = true;
        unset( $robots['max-image-preview'] );
    }
    return $robots;
} );

// Also for responses without a <head> (feeds, sitemaps, files served through WordPress).
add_action( 'send_headers', function () {
    if ( ! prospergenics_2026_site_is_production() && ! headers_sent() ) {
        header( 'X-Robots-Tag: noindex, nofollow' );
    }
} );

/** Whether an SEO plugin is handling meta descriptions and sharing tags. */
function prospergenics_2026_seo_plugin_active() {
    $active = defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) || defined( 'SEOPRESS_VERSION' );
    return (bool) apply_filters( 'prospergenics_2026_seo_plugin_active', $active );
}

/**
 * Page $paged of a listing whose first page is $base: /articles/ -> /articles/page/2/ (or
 * ?paged=2 without pretty permalinks). For the canonical of paged archives (audit ARC-22): each
 * page is its own canonical, filters and sort orders are not.
 */
function prospergenics_2026_paged_url( $base, $paged ) {
    $paged = (int) $paged;
    if ( $paged < 2 ) {
        return $base;
    }
    if ( ! get_option( 'permalink_structure' ) ) {
        return add_query_arg( 'paged', $paged, $base );
    }
    global $wp_rewrite;
    $page_base = ( $wp_rewrite && ! empty( $wp_rewrite->pagination_base ) ) ? $wp_rewrite->pagination_base : 'page';
    return trailingslashit( $base ) . user_trailingslashit( $page_base . '/' . $paged, 'paged' );
}

/** The homepage's sharing text (the page itself hard-codes the same title). */
function prospergenics_2026_front_page_meta() {
    return array(
        'title'       => 'ProsperGenics — Create value together',
        'description' => prospergenics_2026_org_description( 'short' ), // inc/site-chrome/organisation.json
        'image'       => get_template_directory_uri() . '/assets/og-image.jpg',
    );
}

/**
 * A plain-text summary for any singular page: its excerpt if it has one, otherwise the start
 * of its content, cut on a word boundary to at most $max characters.
 */
function prospergenics_2026_summarize( $text, $max = 155 ) {
    // a space where block tags end, so paragraphs and headings don't run together once tags go
    $text = preg_replace( '#</(p|h[1-6]|li|div|blockquote|td|th)>|<br\s*/?>#i', '$0 ', (string) $text );
    $text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( $text ) ) ) );
    if ( mb_strlen( $text ) <= $max ) {
        return $text;
    }
    $cut = mb_substr( $text, 0, $max - 1 );
    $space = mb_strrpos( $cut, ' ' );
    return rtrim( $space ? mb_substr( $cut, 0, $space ) : $cut, ' ,;:.-' ) . '…';
}

/**
 * Whether this request is the homepage itself (audit CON-7). is_front_page() alone is not enough:
 * jengo-listings renders /members/, /tools/coachos/, /courses/html/ ... on top of the front-page
 * query, so is_front_page() is true there too, and those pages got the homepage's sharing tags and
 * Organization schema. The homepage is only the site root, and never a listings page.
 */
function prospergenics_2026_is_homepage_request() {
    if ( ! is_front_page() ) {
        return false;
    }
    if ( function_exists( 'prospergenics_2026_is_listings_page' ) && prospergenics_2026_is_listings_page() ) {
        return false;
    }
    $home = '/' . trim( (string) parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
    $path = function_exists( 'prospergenics_2026_request_path' ) ? prospergenics_2026_request_path() : '/';
    return untrailingslashit( $home ) === untrailingslashit( '/' . ltrim( $path, '/' ) );
}

/**
 * Sharing tags for a jengo-listings page. The plugin prints its own <title>, description and
 * canonical but no Open Graph tags; until it prints og:title / og:description / og:image from its
 * item (plugin work), this gives the page its own URL instead of the homepage's, and
 * inc/listings-pages.php adds og:title, og:description and the twitter title and description
 * from the page's own <title> and description (card #7233; on the finished page, since the plugin
 * prints its title after these tags). Filter 'prospergenics_2026_listings_share_tags' to false once the plugin
 * prints its own.
 */
function prospergenics_2026_listings_meta( $path ) {
    return array(
        'url'   => home_url( '/' . ltrim( (string) $path, '/' ) ),
        'type'  => 'website',
        'image' => get_template_directory_uri() . '/assets/og-image.jpg',
    );
}

/**
 * The theme's own section pages that have no page text to summarise (card #7224): /contact/ and
 * /blog/ (templates; their WordPress page is empty or not there at all), /register/ (a
 * theme route) and the /courses/ and /projects/ archives. Each gets the intro line it shows under
 * its title as its description, and the full set of sharing tags.
 *
 * @return array<string,array{title:string,description:string}> keyed by section
 */
function prospergenics_2026_section_pages() {
    return (array) apply_filters( 'prospergenics_2026_section_pages', array(
        'contact'  => array( 'title' => 'Contact', 'description' => 'Questions about courses, our tools or working with the team? Send ProsperGenics a message, or reach us directly on WhatsApp.' ),
        'register' => array( 'title' => 'Create your member account', 'description' => 'Create your ProsperGenics member account: one account for your profile, courses and articles. It takes a minute.' ),
        'blog'     => array( 'title' => 'Blog', 'description' => 'Stories, lessons and updates from the ProsperGenics community.' ),
        'courses'  => array( 'title' => 'Courses', 'description' => 'Courses from the ProsperGenics community: learn by doing, track your progress and earn a verifiable certificate.' ),
        'projects' => array( 'title' => 'Projects', 'description' => 'Projects, products, services and employers of ProsperGenics members, with each member’s role, contribution and evidence.' ),
    ) );
}

/** Which of those section pages this request is, or ''. */
function prospergenics_2026_section_page() {
    if ( is_post_type_archive( 'pg_course' ) ) {
        return 'courses';
    }
    if ( is_post_type_archive( 'pg_project' ) ) {
        return 'projects';
    }
    if ( function_exists( 'prospergenics_profiles_route' ) && 'register' === prospergenics_profiles_route() ) {
        return 'register';
    }
    $path = trim( (string) parse_url( isset( $_SERVER['REQUEST_URI'] ) ? (string) $_SERVER['REQUEST_URI'] : '', PHP_URL_PATH ), '/' );
    // /contact/ is also served without a WordPress page (functions.php), as a former 404
    if ( is_page( 'contact' ) || ( 'contact' === $path && ! is_singular() ) ) {
        return 'contact';
    }
    if ( is_page( 'blog' ) || ( is_home() && ! is_front_page() ) ) {
        return 'blog';
    }
    return '';
}

/** Sharing tags for a section page: its own text, or the page's excerpt when an editor wrote one. */
function prospergenics_2026_section_meta( $key ) {
    $pages = prospergenics_2026_section_pages();
    if ( ! isset( $pages[ $key ] ) ) {
        return array();
    }
    $post = is_singular() ? get_queried_object() : null;
    $desc = ( $post && has_excerpt( $post ) ) ? prospergenics_2026_summarize( get_the_excerpt( $post ) ) : $pages[ $key ]['description'];
    $archive = array( 'courses' => 'pg_course', 'projects' => 'pg_project' );
    if ( isset( $archive[ $key ] ) ) {
        $url = get_post_type_archive_link( $archive[ $key ] );
    } else {
        $url = $post ? get_permalink( $post ) : home_url( '/' . $key . '/' );
    }
    return array(
        'title'       => $pages[ $key ]['title'] . ' — ProsperGenics',
        'description' => $desc,
        'image'       => get_template_directory_uri() . '/assets/og-image.jpg',
        'url'         => $url ? $url : home_url( '/' . $key . '/' ),
        'type'        => 'website',
    );
}

/**
 * The sharing text of a page the theme serves without a WordPress page behind it (/people/, /experts/,
 * /experts/<slug>/, /companies/, /security-researchers/ ...), or an empty array. The template names it
 * before the header, where it also sets its title:
 *
 *     add_filter( 'prospergenics_2026_route_meta', function () {
 *         return array( 'title' => ..., 'description' => ..., 'path' => '/people/', 'image' => ... );
 *     } );
 *
 * 'image' may be left out (the site's default sharing image) and the description is cut to length.
 */
function prospergenics_2026_route_meta() {
    $m = (array) apply_filters( 'prospergenics_2026_route_meta', array() );
    if ( empty( $m['title'] ) || empty( $m['path'] ) ) {
        return array();
    }
    return array(
        'title'       => (string) $m['title'],
        'description' => prospergenics_2026_summarize( isset( $m['description'] ) ? $m['description'] : '' ),
        'image'       => ! empty( $m['image'] ) ? (string) $m['image'] : get_template_directory_uri() . '/assets/og-image.jpg',
        'url'         => home_url( $m['path'] ),
        'type'        => 'website',
    );
}

/** Collect the meta tags for the current request, or an empty array when there are none. */
function prospergenics_2026_current_meta() {
    if ( prospergenics_2026_is_homepage_request() ) {
        $meta = prospergenics_2026_front_page_meta();
        $meta['url']  = home_url( '/' );
        $meta['type'] = 'website';
        return $meta;
    }
    if ( function_exists( 'prospergenics_2026_is_listings_page' ) && prospergenics_2026_is_listings_page() ) {
        return apply_filters( 'prospergenics_2026_listings_share_tags', true ) ? prospergenics_2026_listings_meta( prospergenics_2026_request_path() ) : array();
    }
    $route = prospergenics_2026_route_meta();
    if ( $route ) {
        return $route;
    }
    $section = prospergenics_2026_section_page();
    if ( '' !== $section ) {
        return prospergenics_2026_section_meta( $section );
    }
    // page-about.php carries its own hand-written description and sharing tags.
    if ( is_page( 'about' ) || ! is_singular() ) {
        return array();
    }
    $post = get_queried_object();
    $description = prospergenics_2026_summarize( has_excerpt( $post ) ? get_the_excerpt( $post ) : $post->post_content );
    if ( '' === $description ) {
        return array();
    }
    return array(
        'title'       => get_the_title( $post ) . ' — ProsperGenics',
        'description' => $description,
        'image'       => has_post_thumbnail( $post ) ? get_the_post_thumbnail_url( $post, 'large' ) : get_template_directory_uri() . '/assets/og-image.jpg',
        'url'         => get_permalink( $post ),
        'type'        => is_singular( 'post' ) ? 'article' : 'website',
    );
}

add_action( 'wp_head', function () {
    if ( prospergenics_2026_seo_plugin_active() ) {
        return;
    }
    $m = prospergenics_2026_current_meta();
    if ( ! $m ) {
        return;
    }
    echo "\n";
    foreach ( prospergenics_2026_meta_tags( $m ) as $t ) {
        printf( '<meta %s="%s" content="%s" />' . "\n", $t[0], esc_attr( $t[1] ), esc_attr( $t[2] ) );
    }
    // WordPress prints a canonical for singular pages only; the theme's own routes need theirs
    if ( prospergenics_2026_route_meta() ) {
        printf( '<link rel="canonical" href="%s" />' . "\n", esc_url( $m['url'] ) );
    }
}, 1 );

/**
 * The meta tags for a set of values, as [attribute, name, content] rows; values that are not
 * set (a listings page has no title or description of ours) are left out.
 *
 * @return array<int,array{0:string,1:string,2:string}>
 */
function prospergenics_2026_meta_tags( array $m ) {
    $m    = array_merge( array( 'title' => '', 'description' => '', 'type' => 'website', 'url' => '', 'image' => '' ), $m );
    $rows = array(
        array( 'name', 'description', $m['description'] ),
        array( 'property', 'og:type', $m['type'] ),
        array( 'property', 'og:site_name', 'ProsperGenics' ),
        array( 'property', 'og:title', $m['title'] ),
        array( 'property', 'og:description', $m['description'] ),
        array( 'property', 'og:url', $m['url'] ),
        array( 'property', 'og:image', $m['image'] ),
        array( 'name', 'twitter:card', 'summary_large_image' ),
        array( 'name', 'twitter:title', $m['title'] ),
        array( 'name', 'twitter:description', $m['description'] ),
        array( 'name', 'twitter:image', $m['image'] ),
    );
    return array_values( array_filter( $rows, function ( $r ) { return '' !== (string) $r[2]; } ) );
}

/*
 * jengo-listings pages print their own canonical. WordPress adds a second one (to the homepage)
 * and a ?p= shortlink when the front page is a static page, because the plugin renders on top of
 * the front-page query: drop core's on those pages.
 */
add_action( 'wp_head', function () {
    if ( function_exists( 'prospergenics_2026_is_listings_page' ) && prospergenics_2026_is_listings_page() ) {
        remove_action( 'wp_head', 'rel_canonical' );
        remove_action( 'wp_head', 'wp_shortlink_wp_head', 10 );
    }
}, 1 );

/** Organization + WebSite structured data for the homepage. */
function prospergenics_2026_front_page_schema() {
    $home = home_url( '/' );
    return array(
        '@context' => 'https://schema.org',
        '@graph'   => array(
            array(
                '@type'        => 'Organization',
                '@id'          => $home . '#organization',
                'name'         => 'ProsperGenics',
                'url'          => $home,
                'logo'         => get_template_directory_uri() . '/assets/logo.png',
                'description'  => prospergenics_2026_org_description( 'long' ),
                'areaServed'   => array( 'Kenya', 'Netherlands' ),
                // Task 6529: Martien is the founder; the others are the founding team, so only he is a schema.org founder.
                'founder'      => array(
                    '@type'    => 'Person',
                    'name'     => 'Martien de Jong',
                    'url'      => $home . 'people/martien/',
                    'jobTitle' => 'Founder',
                ),
                'contactPoint' => array(
                    '@type'       => 'ContactPoint',
                    'contactType' => 'customer service',
                    'telephone'   => '+254741619743',
                    'url'         => 'https://wa.me/254741619743',
                ),
            ),
            array(
                '@type'           => 'WebSite',
                '@id'             => $home . '#website',
                'name'            => 'ProsperGenics',
                'url'             => $home,
                'publisher'       => array( '@id' => $home . '#organization' ),
                'potentialAction' => array(
                    '@type'       => 'SearchAction',
                    'target'      => $home . '?s={search_term_string}',
                    'query-input' => 'required name=search_term_string',
                ),
            ),
        ),
    );
}

add_action( 'wp_head', function () {
    if ( prospergenics_2026_is_homepage_request() ) {
        echo "\n" . '<script type="application/ld+json" class="prospergenics-2026-schema">' . wp_json_encode( prospergenics_2026_front_page_schema(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
    }
}, 24 );

/**
 * SEO God dedup: on pages where this theme outputs its own og:/twitter: tags at
 * wp_head priority 1, suppress SEO God's opengraph and twitter-card output entirely
 * (task 5322). SEO God fires at priority 2 — after us — and would emit duplicate
 * short og:title + twitter:card="summary" tags on the homepage if left enabled.
 * The pre_option_* filters fire inside SEO God's inject_meta_tags() when it reads
 * its own options, so by the time wp_head priority 2 runs WordPress query context
 * (is_front_page()) is already available and correct.
 */
add_filter( 'pre_option_seo_god_optimizer_enable_opengraph', function ( $v ) {
    // /about/ carries its own hand-written tags in page-about.php (current_meta() is empty there), so SEO God's would be a second set
    return ( prospergenics_2026_current_meta() || is_page( 'about' ) ) ? false : $v;
} );

add_filter( 'pre_option_seo_god_optimizer_enable_twitter_cards', function ( $v ) {
    return ( prospergenics_2026_current_meta() || is_page( 'about' ) ) ? false : $v;
} );

/**
 * Yoast supplement for the front page (task 5322, prospergenics.com production).
 * When Yoast is active the theme's own og: block (priority 2) is suppressed. Yoast
 * outputs some front-page og: tags but omits og:image and og:description when nothing
 * is configured in its admin, and its og:title comes from the page title template
 * ("Home - Prospergenics", 20 chars -- below the 30-char minimum). Output our own
 * tags at priority 0, before Yoast's priority-1 pass, so our values are first in the
 * HTML; parsers use the first occurrence of each og: property.
 */
if ( defined( 'WPSEO_VERSION' ) ) {
    add_action( 'wp_head', function () {
        if ( ! prospergenics_2026_is_homepage_request() ) {
            // Yoast has no image for the theme's own pages and the listings pages: the sharing image only
            $m = prospergenics_2026_yoast_meta();
            if ( ! $m && function_exists( 'prospergenics_2026_is_listings_page' ) && prospergenics_2026_is_listings_page() ) {
                $m = prospergenics_2026_listings_meta( prospergenics_2026_request_path() );
            }
            if ( $m && '' !== (string) $m['image'] ) {
                printf( '<meta property="og:image" content="%s" />' . "\n", esc_url( $m['image'] ) );
                printf( '<meta name="twitter:image" content="%s" />' . "\n", esc_url( $m['image'] ) );
            }
            return;
        }
        $meta = prospergenics_2026_front_page_meta();
        printf( '<meta property="og:title" content="%s" />' . "\n", esc_attr( $meta['title'] ) );
        printf( '<meta name="twitter:title" content="%s" />' . "\n", esc_attr( $meta['title'] ) );
        printf( '<meta property="og:description" content="%s" />' . "\n", esc_attr( $meta['description'] ) );
        printf( '<meta property="og:image" content="%s" />' . "\n", esc_url( $meta['image'] ) );
        printf( '<meta name="twitter:image" content="%s" />' . "\n", esc_url( $meta['image'] ) );
    }, 0 );
}

/**
 * Yoast prints <meta name="description"> from its own per-page SEO field, which is empty on the
 * homepage, so it falls back to the bare site tagline ("Prospergenics"; task 797). On the homepage
 * hand Yoast the theme's description for the description, Open Graph and Twitter tags instead of
 * printing a second tag. The filters are inert when Yoast is not active.
 */
foreach ( array( 'wpseo_metadesc', 'wpseo_opengraph_desc', 'wpseo_twitter_description' ) as $prospergenics_2026_yoast_filter ) {
    add_filter( $prospergenics_2026_yoast_filter, function ( $description ) {
        if ( prospergenics_2026_is_homepage_request() ) {
            $meta = prospergenics_2026_front_page_meta();
            return $meta['description'];
        }
        if ( '' !== trim( (string) $description ) ) {
            return $description; // written by an editor in Yoast
        }
        $meta = prospergenics_2026_yoast_meta();
        return $meta ? $meta['description'] : $description;
    } );
}
unset( $prospergenics_2026_yoast_filter );

/**
 * The pages Yoast knows nothing about, on production only (test has no Yoast; measured 17 Dec 2026).
 * The theme serves /people/, /experts/, /companies/, /contact/ and others without a WordPress page
 * behind them, so Yoast had no title for them and every one was just "Prospergenics", without a
 * description or a canonical; the archives read "Articles Archive - Prospergenics". This is the text
 * Yoast gets for them: what the theme prints itself where no SEO plugin runs. Singular pages other
 * than the section pages stay Yoast's.
 *
 * @return array title, description, image, url, type; or empty
 */
function prospergenics_2026_yoast_meta() {
    $m = prospergenics_2026_route_meta();
    if ( ! $m && function_exists( 'prospergenics_articles_is_listing' ) && prospergenics_articles_is_listing() ) {
        $m = prospergenics_articles_current_meta();
        $m['title'] .= ' — ProsperGenics';
    }
    if ( ! $m && '' !== prospergenics_2026_section_page() ) {
        $m = prospergenics_2026_section_meta( prospergenics_2026_section_page() );
    }
    return $m;
}

foreach ( array( 'wpseo_title', 'wpseo_opengraph_title' ) as $prospergenics_2026_yoast_filter ) {
    add_filter( $prospergenics_2026_yoast_filter, function ( $title ) {
        $meta = is_paged() ? array() : prospergenics_2026_yoast_meta(); // "Page 2 of 6" is Yoast's
        return $meta ? $meta['title'] : $title;
    } );
}
foreach ( array( 'wpseo_canonical', 'wpseo_opengraph_url' ) as $prospergenics_2026_yoast_filter ) {
    add_filter( $prospergenics_2026_yoast_filter, function ( $url ) {
        $meta = '' === trim( (string) $url ) ? prospergenics_2026_yoast_meta() : array();
        return $meta ? $meta['url'] : $url;
    } );
}
unset( $prospergenics_2026_yoast_filter );

/**
 * A template's own title wins from Yoast's. The templates name their title on
 * 'pre_get_document_title' at priority 10; Yoast answers the same filter at 15 whatever is there, so
 * /experts/lessy/ was titled "Prospergenics" on production. Remember ours just before, put it back after.
 */
function prospergenics_2026_template_title( $title = null ) {
    static $own = '';
    if ( null !== $title ) {
        $own = (string) $title;
    }
    return $own;
}
add_filter( 'pre_get_document_title', function ( $title ) {
    prospergenics_2026_template_title( $title );
    return $title;
}, 14 );
add_filter( 'pre_get_document_title', function ( $title ) {
    $own = prospergenics_2026_template_title();
    return '' !== $own ? $own : $title;
}, 16 );

/**
 * Noindex author archives, category archives, and duplicate/low-value WP pages.
 * These URLs dilute crawl budget: author pages expose usernames with no unique content;
 * category archives list posts already covered by the posts themselves; the slug pages
 * below (/home/ /diko/ /frank/ /lessy/ /sandra/) are legacy stubs superseded by /people/*.
 *
 * Yoast SEO (active on this site) uses wpseo_robots for the robots meta tag; wp_robots is
 * the fallback when Yoast is not active. Both filters are set so neither code path produces
 * an indexable URL.
 *
 * JengoWork task 3371.
 */
function prospergenics_2026_noindex_page_slugs() {
    return array( 'home', 'diko', 'frank', 'lessy', 'sandra' );
}

add_filter( 'wpseo_robots', function ( $robots ) {
    if ( is_author() || is_category() ) {
        return 'noindex, follow';
    }
    if ( is_page( prospergenics_2026_noindex_page_slugs() ) ) {
        return 'noindex, follow';
    }
    return $robots;
} );

add_filter( 'wp_robots', function ( $robots ) {
    if ( is_author() || is_category() ) {
        $robots['noindex'] = true;
        unset( $robots['max-image-preview'] );
        return $robots;
    }
    if ( is_page( prospergenics_2026_noindex_page_slugs() ) ) {
        $robots['noindex'] = true;
        unset( $robots['max-image-preview'] );
    }
    return $robots;
} );

/**
 * Remove author and category sitemap sections from the Yoast sitemap index so
 * Googlebot does not request those sitemap files at all.
 */
add_filter( 'wpseo_sitemap_index', function ( $index ) {
    $index = preg_replace( '/<sitemap>[^<]*<loc>[^<]*\/author-sitemap\.xml[^<]*<\/loc>.*?<\/sitemap>\s*/s', '', $index );
    $index = preg_replace( '/<sitemap>[^<]*<loc>[^<]*\/category-sitemap\.xml[^<]*<\/loc>.*?<\/sitemap>\s*/s', '', $index );
    return $index;
}, 20 );

/**
 * Remove individual duplicate/stub pages from Yoast's page sitemap entries.
 */
add_filter( 'wpseo_sitemap_entry', function ( $url, $type, $object ) {
    if ( $object instanceof WP_Post ) { // Yoast passes the object's own post type ('page' here), not 'post'
        if ( in_array( $object->post_name, prospergenics_2026_noindex_page_slugs(), true ) ) {
            return false;
        }
    }
    return $url;
}, 10, 3 );

/**
 * Append a ## Tools section to the SEO God llms.txt (task 9823).
 *
 * Idempotent: no-op when ## Tools is already present. Inserts before
 * ## Programs so the section order is Tools -> Programs -> About.
 */
function prospergenics_llms_txt_tools_section( string $content ): string {
    if ( str_contains( $content, '## Tools' ) ) {
        return $content;
    }
    $tools = "\n## Tools\n\n"
        . "- [Jengo - Autonomous AI Development Agent](https://martiendejong.nl/jengo-portfolio/)\n"
        . "- [SEO God - AI Visibility and SEO Platform](https://seogod.promotiemeester.nl/)\n"
        . "- [CoachOS - Coaching Platform](https://prospergenics.com/tools/coachos/)\n";

    if ( str_contains( $content, '## Programs' ) ) {
        return str_replace( '## Programs', $tools . '## Programs', $content );
    }
    return rtrim( $content ) . "\n" . $tools;
}
add_filter( 'seo_god_llms_txt_content', 'prospergenics_llms_txt_tools_section' );

<?php
/**
 * Courses track: URLs, templates, assets and head tags.
 *
 *   /courses/                               archive-pg_course.php (filters ?category= &level= &sort=)
 *   /courses/<slug>/                        single-pg_course.php
 *   /courses/<slug>/lessons/<lesson-slug>/  single-pg_lesson.php
 *   /courses/<slug>/lessons/<lesson-slug>/notes/  the lesson as a PDF to keep offline (notes.php)
 *   /courses/<slug>/certificate/            the learner's own certificate PDF
 *   /courses/my/                            courses-my.php (my courses, progress, certificates)
 *   /courses/verify/[<code>/]               courses-verify.php (public certificate check)
 *   /courses/reminders/stop/?u=&t=          courses-reminders.php (one-click stop of the weekly reminders)
 *   /courses/instructor/<id>-<name>/        courses-instructor.php
 *   /instructor/dashboard/                  courses-dashboard.php
 *   /instructor/courses/new/                courses-wizard.php
 *   /instructor/courses/<id>/edit/          courses-wizard.php
 *
 * The /courses/ archive and single course URLs come from the pg_course post type itself. The
 * extra rules are added at the top so they win over the post type's own generic rules and over
 * a WordPress page that happens to have the slug "courses".
 *
 * /courses/<slug>/ is shared with the jengo-listings plugin (the curated catalogue): the theme
 * answers it only for a published pg_course with that slug, the plugin every other one (card
 * #6524, prospergenics_courses_theme_route()). A new course never takes a listings course's slug
 * (data-model.php).
 */

defined( 'ABSPATH' ) || exit;

/** Bump to flush rewrite rules once after a deploy that changes them. */
const PROSPERGENICS_COURSES_REWRITE_VERSION = '3';

add_filter( 'query_vars', function ( $vars ) {
	return array_merge( $vars, array( 'pg_courses_view', 'pg_courses_code', 'pg_courses_user', 'pg_courses_edit', 'pg_courses_course', 'pg_courses_notes' ) );
} );

add_action( 'init', function () {
	$rules = array(
		'courses/my/?$'                               => 'index.php?pg_courses_view=my',
		'courses/verify/?$'                           => 'index.php?pg_courses_view=verify',
		'courses/reminders/stop/?$'                   => 'index.php?pg_courses_view=reminders',
		'courses/verify/([A-Za-z0-9-]+)/?$'           => 'index.php?pg_courses_view=verify&pg_courses_code=$matches[1]',
		'courses/instructor/([0-9]+)(?:-[^/]*)?/?$'   => 'index.php?pg_courses_view=instructor&pg_courses_user=$matches[1]',
		'courses/([^/]+)/lessons/([^/]+)/?$'          => 'index.php?pg_lesson=$matches[2]&pg_courses_course=$matches[1]',
		'courses/([^/]+)/lessons/([^/]+)/notes/?$'    => 'index.php?pg_lesson=$matches[2]&pg_courses_course=$matches[1]&pg_courses_notes=1',
		'courses/([^/]+)/certificate/?$'              => 'index.php?pg_courses_view=certificate&pg_courses_course=$matches[1]',
		'instructor/?$'                               => 'index.php?pg_courses_view=dashboard',
		'instructor/dashboard/?$'                     => 'index.php?pg_courses_view=dashboard',
		'instructor/courses/new/?$'                   => 'index.php?pg_courses_view=wizard',
		'instructor/courses/([0-9]+)/edit/?$'         => 'index.php?pg_courses_view=wizard&pg_courses_edit=$matches[1]',
	);
	foreach ( $rules as $regex => $query ) {
		add_rewrite_rule( '^' . $regex, $query, 'top' );
	}
	if ( get_option( '_pg_courses_rewrite_version' ) !== PROSPERGENICS_COURSES_REWRITE_VERSION ) {
		// after the post types are registered (priority 5), once per version
		add_action( 'wp_loaded', function () {
			flush_rewrite_rules( false );
			update_option( '_pg_courses_rewrite_version', PROSPERGENICS_COURSES_REWRITE_VERSION, true );
		} );
	}
}, 6 );

add_action( 'after_switch_theme', function () {
	delete_option( '_pg_courses_rewrite_version' );
} );

/**
 * /courses/ must be the course archive even when something else (a page with the slug
 * "courses", or a plugin rule added later) would claim it: force the query for exactly that
 * path. Plugins that answer /courses/ themselves before WordPress parses the request (e.g. on
 * init with exit) still win; see the report for jengo-listings.
 */
add_filter( 'request', function ( $vars ) {
	if ( preg_match( '#^courses(?:/page/([0-9]+))?$#', prospergenics_courses_request_path(), $m ) ) {
		$vars = array( 'post_type' => 'pg_course' );
		if ( ! empty( $m[1] ) ) {
			$vars['paged'] = (int) $m[1];
		}
	}
	return $vars;
} );

/** The request's path below the site's root, without slashes at the ends ('courses/html'). */
function prospergenics_courses_request_path() {
	// WordPress's own parsed path first: the Simple Translation Manager plugin strips a language prefix (/nl/courses/) from it before the request filters run
	if ( ! empty( $GLOBALS['wp'] ) && isset( $GLOBALS['wp']->request ) && '' !== trim( (string) $GLOBALS['wp']->request, '/' ) ) {
		return trim( (string) $GLOBALS['wp']->request, '/' );
	}
	$path = isset( $_SERVER['REQUEST_URI'] ) ? (string) parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
	$home = (string) parse_url( home_url( '/' ), PHP_URL_PATH );
	return trim( substr( $path, strlen( rtrim( $home, '/' ) ) ), '/' );
}

/**
 * Who answers /courses/<slug>/ (card #6524). The jengo-listings plugin holds the curated course
 * catalogue and claims every /courses/<slug>/ with a rewrite rule of its own, ahead of this post
 * type's; courses made with this theme's wizard (pg_course) live at the same kind of URL. As the
 * team agreed on 19 Nov, the theme answers /courses/<slug>/, and its own pages under it (lessons,
 * lesson notes, certificate), only when a PUBLISHED pg_course has that slug; any other
 * /courses/<slug>/ (the plugin's courses, drafts, unknown slugs) is left to the plugin. Fixed words
 * (/courses/my/, /courses/verify/, ...) keep their own rules. Pure.
 *
 * @param string   $rel       Request path as prospergenics_courses_request_path() gives it.
 * @param callable $published function ( string $segment ): string, the post_name of the published
 *                            pg_course the URL segment names, or ''.
 * @return array|null The query vars of the theme's own rule for that URL, or null: leave the request alone.
 */
function prospergenics_courses_theme_route( $rel, $published ) {
	if ( ! preg_match( '#^courses/([^/]+)(?:/(certificate|lessons/([^/]+)(/notes)?))?$#', (string) $rel, $m )
		|| in_array( strtolower( $m[1] ), prospergenics_courses_reserved_slugs(), true ) ) {
		return null;
	}
	$slug = (string) call_user_func( $published, $m[1] );
	if ( '' === $slug ) {
		return null;
	}
	if ( empty( $m[2] ) ) {
		return array( 'pg_course' => $slug, 'post_type' => 'pg_course', 'name' => $slug );
	}
	if ( 'certificate' === $m[2] ) {
		return array( 'pg_courses_view' => 'certificate', 'pg_courses_course' => $slug );
	}
	$vars = array( 'pg_lesson' => $m[3], 'post_type' => 'pg_lesson', 'name' => $m[3], 'pg_courses_course' => $slug );
	if ( ! empty( $m[4] ) ) {
		$vars['pg_courses_notes'] = '1';
	}
	return $vars;
}

/**
 * The post_name of the published pg_course a /courses/<segment>/ URL names, or ''. One query on
 * the posts table's post_name index, remembered for the rest of the request.
 */
function prospergenics_courses_published_slug( $segment ) {
	static $seen = array();
	$slug = sanitize_title_for_query( (string) $segment );
	if ( '' === $slug ) {
		return '';
	}
	if ( ! array_key_exists( $slug, $seen ) ) {
		global $wpdb;
		$name          = $wpdb->get_var( $wpdb->prepare( "SELECT post_name FROM {$wpdb->posts} WHERE post_name = %s AND post_type = 'pg_course' AND post_status = 'publish' LIMIT 1", $slug ) );
		$seen[ $slug ] = is_string( $name ) ? $name : '';
	}
	return $seen[ $slug ];
}

// The theme takes its own course's URL: the query vars WordPress matched (the plugin's) make way for
// those of the theme's rule; vars the visitor put in the query string (?preview=, ?replytocom=) stay.
add_filter( 'request', function ( $vars ) {
	$route = prospergenics_courses_theme_route( prospergenics_courses_request_path(), 'prospergenics_courses_published_slug' );
	if ( null === $route ) {
		return $vars;
	}
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- only which keys were asked for
	return array_merge( array_intersect_key( (array) $vars, $_GET ), $route );
} );

/** Lessons live under their course: /courses/<course>/lessons/<lesson>/. */
add_filter( 'post_type_link', function ( $link, $post ) {
	if ( 'pg_lesson' !== $post->post_type ) {
		return $link;
	}
	$course_id = prospergenics_courses_course_of( $post );
	if ( ! $course_id || '' === $post->post_name ) {
		return $link;
	}
	return home_url( '/courses/' . get_post_field( 'post_name', $course_id ) . '/lessons/' . $post->post_name . '/' );
}, 10, 2 );

/**
 * The user behind /courses/instructor/<id>/, or null: only someone who teaches (may edit courses
 * and has a published course) has a page. Anyone else, an administrator account included, is a
 * 404 that never shows their name.
 */
function prospergenics_courses_public_instructor( $user_id ) {
	$user = $user_id ? get_userdata( (int) $user_id ) : false;
	if ( ! $user || ! user_can( $user, 'edit_pg_courses' ) ) {
		return null;
	}
	$has = get_posts( array( 'post_type' => 'pg_course', 'post_status' => 'publish', 'author' => $user->ID, 'posts_per_page' => 1, 'fields' => 'ids' ) );
	return $has ? $user : null;
}

/** URL of the public instructor page. */
function prospergenics_courses_instructor_url( $user_id ) {
	$user = get_userdata( $user_id );
	return $user ? home_url( '/courses/instructor/' . prospergenics_courses_instructor_path( $user->ID, $user->display_name ) . '/' ) : '';
}

function prospergenics_courses_wizard_url( $course_id = 0 ) {
	return $course_id ? home_url( '/instructor/courses/' . (int) $course_id . '/edit/' ) : home_url( '/instructor/courses/new/' );
}

/** The track's own view for this request ('' when none). */
function prospergenics_courses_view() {
	$view = get_query_var( 'pg_courses_view' );
	return in_array( $view, array( 'my', 'verify', 'instructor', 'certificate', 'dashboard', 'wizard', 'reminders' ), true ) ? $view : '';
}

/** Whether this request is one of the track's pages (for assets and head tags). */
function prospergenics_courses_is_course_page() {
	return is_post_type_archive( 'pg_course' ) || is_singular( array( 'pg_course', 'pg_lesson' ) ) || '' !== prospergenics_courses_view();
}

// Our own views are not the blog home.
add_action( 'parse_query', function ( $q ) {
	if ( $q->is_main_query() && $q->get( 'pg_courses_view' ) ) {
		$q->is_home = false;
		$q->is_404  = false;
	}
} );

/** Main query of /courses/: filters, sort, 12 per page. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->get( 'pg_courses_view' ) ) {
		// Nothing to list; skip the default posts query.
		$q->set( 'post_type', 'pg_course' );
		$q->set( 'posts_per_page', 1 );
		$q->set( 'no_found_rows', true );
		return;
	}
	if ( ! $q->is_post_type_archive( 'pg_course' ) ) {
		return;
	}
	$f = prospergenics_courses_current_filters();
	$q->set( 'posts_per_page', 12 );
	foreach ( prospergenics_courses_category_query_vars( $f['category'] ) as $var => $value ) {
		$q->set( $var, $value );
	}
	$meta = array();
	if ( $f['level'] ) {
		$meta['level'] = array( 'key' => '_pg_courses_level', 'value' => $f['level'] );
	}
	if ( 'popular' === $f['sort'] ) {
		// Include courses without enrolments too (they sort last); EXISTS alone would drop them.
		$meta['popular'] = array(
			'relation'       => 'OR',
			'popular_clause' => array( 'key' => '_pg_courses_enrolment_count', 'type' => 'NUMERIC', 'compare' => 'EXISTS' ),
			array( 'key' => '_pg_courses_enrolment_count', 'compare' => 'NOT EXISTS' ),
		);
		$q->set( 'orderby', array( 'popular_clause' => 'DESC', 'date' => 'DESC' ) );
	} else {
		$q->set( 'orderby', array( 'date' => 'DESC', 'ID' => 'DESC' ) );
	}
	if ( $meta ) {
		$q->set( 'meta_query', array_merge( array( 'relation' => 'AND' ), $meta ) );
	}
} );

/** @return array{category:string,level:string,sort:string} the archive filters from the query string */
function prospergenics_courses_current_filters() {
	// phpcs:disable WordPress.Security.NonceVerification -- read-only GET filters
	$cat = isset( $_GET['category'] ) ? sanitize_title( wp_unslash( $_GET['category'] ) ) : '';
	return array(
		'category' => $cat,
		'level'    => isset( $_GET['level'] ) ? prospergenics_courses_sanitize_level( wp_unslash( $_GET['level'] ) ) : '',
		'sort'     => isset( $_GET['sort'] ) ? prospergenics_courses_sanitize_sort( wp_unslash( $_GET['sort'] ) ) : 'newest',
	);
	// phpcs:enable
}

/**
 * Serve the track's own views; keep lessons on their canonical URL and away from embeds.
 * Runs before redirect_canonical (10) and the theme's other template_redirect hooks.
 */
add_action( 'template_redirect', function () {
	if ( is_singular( 'pg_lesson' ) ) {
		$lesson = get_queried_object();
		$course_id = prospergenics_courses_course_of( $lesson );
		// Lessons of unpublished courses or modules do not exist for anyone who cannot edit them.
		$hidden = $course_id && ! current_user_can( 'edit_post', $lesson->ID )
			&& ( 'publish' !== get_post_status( $course_id ) || 'publish' !== get_post_status( $lesson->post_parent ) );
		if ( is_embed() || ! $course_id || $hidden ) {
			prospergenics_courses_404();
			return;
		}
		$want = (string) parse_url( get_permalink( $lesson ), PHP_URL_PATH );
		$have = isset( $_SERVER['REQUEST_URI'] ) ? (string) parse_url( wp_unslash( $_SERVER['REQUEST_URI'] ), PHP_URL_PATH ) : '';
		if ( get_query_var( 'pg_courses_notes' ) ) {
			if ( $want . 'notes/' !== trailingslashit( $have ) ) {
				wp_safe_redirect( prospergenics_courses_notes_url( $lesson ), 301 );
				exit;
			}
			prospergenics_courses_serve_notes( $lesson ); // exits
		}
		if ( $want !== $have ) {
			wp_safe_redirect( get_permalink( $lesson ), 301 );
			exit;
		}
		return;
	}
	$view = prospergenics_courses_view();
	if ( '' === $view ) {
		return;
	}
	if ( 'certificate' === $view ) {
		$course = get_page_by_path( sanitize_title( get_query_var( 'pg_courses_course' ) ), OBJECT, 'pg_course' );
		if ( ! $course || 'publish' !== $course->post_status ) {
			prospergenics_courses_404();
			return;
		}
		prospergenics_courses_serve_certificate( $course );
	}
	$templates = array(
		'my'         => 'courses-my.php',
		'verify'     => 'courses-verify.php',
		'instructor' => 'courses-instructor.php',
		'dashboard'  => 'courses-dashboard.php',
		'wizard'     => 'courses-wizard.php',
		'reminders'  => 'courses-reminders.php',
	);
	status_header( 200 );
	nocache_headers();
	include get_template_directory() . '/' . $templates[ $view ];
	exit;
}, 5 );

/** Turn the current request into a 404 rendered by the theme's 404.php. */
function prospergenics_courses_404() {
	global $wp_query;
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}

/** Titles for the track's own views (the post type pages get theirs from WordPress). */
add_filter( 'document_title_parts', function ( $parts ) {
	$titles = array(
		'my'         => 'My courses',
		'verify'     => 'Verify a certificate',
		'dashboard'  => 'Instructor dashboard',
		'wizard'     => get_query_var( 'pg_courses_edit' ) ? 'Edit course' : 'Create a course',
		'reminders'  => 'Learning reminders',
	);
	$view = prospergenics_courses_view();
	if ( isset( $titles[ $view ] ) ) {
		$parts['title'] = $titles[ $view ];
	} elseif ( 'instructor' === $view ) {
		// Not an instructor: the template answers 404 and WordPress' "Page not found" title stays.
		$user = prospergenics_courses_public_instructor( (int) get_query_var( 'pg_courses_user' ) );
		if ( $user ) {
			$parts['title'] = $user->display_name . ' – Instructor';
		}
	} elseif ( is_post_type_archive( 'pg_course' ) ) {
		$parts['title'] = 'Courses';
	}
	return $parts;
} );

/** Learning pages and personal pages stay out of search engines. */
add_filter( 'wp_robots', function ( $robots ) {
	$view = prospergenics_courses_view();
	if ( is_singular( 'pg_lesson' ) || ( '' !== $view && 'instructor' !== $view ) ) {
		$robots['noindex']  = true;
		$robots['nofollow'] = true;
		unset( $robots['max-image-preview'] );
	} elseif ( is_post_type_archive( 'pg_course' ) && prospergenics_courses_filters_active( prospergenics_courses_current_filters() ) ) {
		// a filtered or re-sorted /courses/ is a subset of the canonical archive (audit ARC-22)
		$robots['noindex'] = true;
	}
	return $robots;
}, 20 );

/** Whether the archive filters narrow or re-sort the list (?category=, ?level=, ?sort=popular). */
function prospergenics_courses_filters_active( array $f ) {
	return '' !== $f['category'] || '' !== $f['level'] || 'newest' !== $f['sort'];
}

/** Canonical of the /courses/ archive: without filters, page number kept (audit ARC-22). */
function prospergenics_courses_archive_canonical() {
	$base  = get_post_type_archive_link( 'pg_course' );
	$base  = $base ? $base : home_url( '/courses/' );
	$paged = max( 1, (int) get_query_var( 'paged' ) );
	return function_exists( 'prospergenics_2026_paged_url' ) ? prospergenics_2026_paged_url( $base, $paged ) : $base;
}

// Lesson pages: no sharing/description tags from inc/seo.php, which would print the start of
// the (gated) lesson text into the page head.
add_filter( 'prospergenics_2026_seo_plugin_active', function ( $active ) {
	return $active || is_singular( 'pg_lesson' );
} );

add_action( 'wp_enqueue_scripts', function () {
	if ( ! prospergenics_courses_is_course_page() ) {
		return;
	}
	$dir = get_template_directory();
	$uri = get_template_directory_uri();
	$css = '/assets/platform/courses.css';
	$js  = '/assets/platform/courses.js';
	wp_enqueue_style( 'pg-courses', $uri . $css, array(), file_exists( $dir . $css ) ? (string) filemtime( $dir . $css ) : null );
	wp_enqueue_script( 'pg-courses', $uri . $js, array(), file_exists( $dir . $js ) ? (string) filemtime( $dir . $js ) : null, true );
	// The wizard (and its quiz editor) is a separate script, so lesson pages stay light (#6469).
	if ( 'wizard' === prospergenics_courses_view() && is_user_logged_in() ) {
		$wjs = '/assets/platform/courses-wizard.js';
		wp_enqueue_script( 'pg-courses-wizard', $uri . $wjs, array(), file_exists( $dir . $wjs ) ? (string) filemtime( $dir . $wjs ) : null, true );
		wp_add_inline_script( 'pg-courses-wizard', 'window.pgCoursesWizard = ' . wp_json_encode( prospergenics_courses_wizard_config() ) . ';', 'before' );
	}
} );

/** Canonical for /courses/ (its description and sharing tags: inc/seo.php); schema.org Course for course pages. */
add_action( 'wp_head', function () {
	if ( is_post_type_archive( 'pg_course' ) && function_exists( 'prospergenics_2026_seo_plugin_active' ) && ! prospergenics_2026_seo_plugin_active() ) {
		echo '<link rel="canonical" href="' . esc_url( prospergenics_courses_archive_canonical() ) . '" />' . "\n";
	}
	if ( ! is_singular( 'pg_course' ) ) {
		return;
	}
	$course     = get_queried_object();
	$instructor = get_userdata( (int) $course->post_author );
	$schema     = array(
		'@context'    => 'https://schema.org',
		'@type'       => 'Course',
		'name'        => get_the_title( $course ),
		'description' => wp_strip_all_tags( has_excerpt( $course ) ? get_the_excerpt( $course ) : wp_trim_words( $course->post_content, 40 ) ),
		'url'         => get_permalink( $course ),
		'provider'    => array( '@type' => 'Organization', 'name' => 'ProsperGenics', 'url' => home_url( '/' ) ),
		'offers'      => array( '@type' => 'Offer', 'category' => prospergenics_courses_is_free( $course->ID ) ? 'Free' : 'Paid', 'price' => prospergenics_courses_price( $course->ID ), 'priceCurrency' => apply_filters( 'prospergenics_courses_currency', 'EUR' ) ),
	);
	if ( $instructor ) {
		$schema['instructor'] = array( '@type' => 'Person', 'name' => $instructor->display_name );
	}
	if ( has_post_thumbnail( $course ) ) {
		$schema['image'] = get_the_post_thumbnail_url( $course, 'large' );
	}
	echo '<script type="application/ld+json">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . "</script>\n";
}, 3 );
